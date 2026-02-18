<template>
    <main class="calculator-layout">
        <section class="panel">
            <h1 class="calculator-title">Greg's Calc Pro</h1>
            <p class="calculator-subtitle">Evaluate expressions and keep the latest answers in your ticker tape.</p>

            <form data-testid="calculator-form" @submit.prevent="evaluateExpression">
                <div class="form-group">
                    <label class="form-label" for="expression">Expression</label>
                    <input
                        ref="expressionInput"
                        id="expression"
                        v-model="expression"
                        @keydown="handleExpressionKeydown"
                        data-testid="expression-input"
                        class="expression-input"
                        type="text"
                        placeholder="(2 + 3) * 4"
                        autocomplete="off"
                    >
                </div>

                <p v-if="formError" data-testid="form-error" class="field-error" role="alert">
                    {{ formError }}
                </p>

                <div class="keypad">
                    <button
                        v-for="token in keypadTokens"
                        :key="token"
                        type="button"
                        @click="appendToken(token)"
                    >
                        {{ token }}
                    </button>
                    <button class="keypad-action" type="button" @click="backspaceExpression">Back</button>
                    <button class="keypad-action" type="button" @click="clearExpression">AC</button>
                </div>

                <button
                    data-testid="evaluate-button"
                    class="primary-button"
                    type="submit"
                    :disabled="isEvaluateDisabled"
                >
                    {{ isSubmitting ? 'Evaluating...' : 'Evaluate' }}
                </button>
            </form>
        </section>

        <section class="panel">
            <header class="tape-header">
                <h2 class="tape-title">Ticker Tape</h2>
                <button
                    data-testid="clear-all-button"
                    class="secondary-button"
                    type="button"
                    :disabled="isClearDisabled"
                    @click="clearTape"
                >
                    {{ isClearingTape ? 'Clearing...' : 'Clear All' }}
                </button>
            </header>

            <p v-if="tapeError" data-testid="tape-error" class="tape-error" role="alert">
                {{ tapeError }}
            </p>

            <p v-if="isLoadingTape" class="tape-loading">Loading calculations...</p>

            <ul v-else-if="hasCalculations" class="tape-list">
                <li
                    v-for="(calculation, index) in calculations"
                    :key="calculation.id ?? `${calculation.expression}-${index}`"
                    class="tape-row"
                    data-testid="tape-item"
                >
                    <div>
                        <p class="tape-expression">{{ calculation.expression }}</p>
                        <p class="tape-result">= {{ calculation.result }}</p>
                    </div>
                    <button
                        :data-testid="`delete-calculation-${calculation.id}`"
                        class="danger-button"
                        type="button"
                        :disabled="calculation.id === null"
                        @click="removeFromTape(calculation.id)"
                    >
                        Delete
                    </button>
                </li>
            </ul>

            <p v-else class="tape-empty">No calculations yet.</p>
        </section>
    </main>
</template>
<script setup>
import { computed, nextTick, onMounted, onUnmounted, ref, watch } from 'vue';
import {
    clearCalculations,
    createCalculation,
    deleteCalculation,
    fetchCalculations,
    sortCalculationsNewestFirst,
} from '../api/calculations';
import { evaluateCalculatorExpression } from '../utils/expressionEvaluator';

// Core input/tape state for the calculator UI.
const expression = ref('');
const calculations = ref([]);
const formError = ref('');
const tapeError = ref('');
const isLoadingTape = ref(false);
const isSubmitting = ref(false);
const isClearingTape = ref(false);
const expressionInput = ref(null);

const keypadTokens = ['7', '8', '9', '/', '4', '5', '6', '*', '1', '2', '3', '-', '0', '.', '(', ')', '+'];
const keypadTokenSet = new Set(keypadTokens);
const hasCalculations = computed(() => calculations.value.length > 0);
const trimmedExpression = computed(() => expression.value.trim());
const isEvaluateDisabled = computed(() => isSubmitting.value || trimmedExpression.value.length === 0);
const isClearDisabled = computed(() => !hasCalculations.value || isClearingTape.value);

/**
 * Clear stale form errors as soon as the user edits the expression.
 *
 * Why: a prior validation/runtime error should not keep showing after the user starts correcting input.
 * Example: after "Expression is invalid.", typing any character clears the message immediately.
 */
watch(expression, () => {
    if (!formError.value) {
        return;
    }

    formError.value = '';
});

/**
 * Register global keyboard shortcuts, fetch initial tape data, and focus the input.
 *
 * Why: users should be able to start typing immediately and see existing history without extra clicks.
 * Example: first render loads `/api/calculations` and focuses the expression field.
 */
onMounted(async () => {
    window.addEventListener('keydown', handleWindowKeydown);
    await Promise.all([loadTape(), nextTick()]);
    expressionInput.value?.focus();
});

/**
 * Remove global keyboard listeners when the component unmounts.
 *
 * Why: prevents leaked listeners that could trigger calculator shortcuts on unrelated pages.
 * Example: navigating away should stop `=` from submitting hidden calculator state.
 */
onUnmounted(() => {
    window.removeEventListener('keydown', handleWindowKeydown);
});

/**
 * Append one keypad token to the current expression.
 *
 * Why: tokenized insertion keeps button presses and keyboard shortcuts behaviorally identical.
 * Example: expression "1+" with token "2" becomes "1+2".
 */
function appendToken(token) {
    expression.value += token;
}

/**
 * Remove the last character from the expression.
 *
 * Why: mirrors standard calculator "Back" behavior without resetting the whole field.
 * Example: "12+3" becomes "12+"; empty string stays empty.
 */
function backspaceExpression() {
    expression.value = expression.value.slice(0, -1);
}

/**
 * Reset expression input and return focus to the field.
 *
 * Why: "AC" and Escape should both produce a clean entry state ready for immediate typing.
 * Example: "9*9" becomes ""; focus remains in the expression input.
 */
function clearExpression() {
    expression.value = '';
    expressionInput.value?.focus();
}

/**
 * Handle key presses while the expression input itself is focused.
 *
 * Why: Enter and "=" should submit, Escape should clear, while IME composition is ignored.
 * Example: pressing Enter submits when input has text; pressing Escape clears instead of submitting.
 */
function handleExpressionKeydown(event) {
    if (event.isComposing) {
        return;
    }

    if (isEvaluateKey(event.key)) {
        event.preventDefault();

        if (!isEvaluateDisabled.value) {
            evaluateExpression();
        }

        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        clearExpression();
    }
}

/**
 * Handle global shortcuts when focus is outside editable elements.
 *
 * Why: users can type directly into the calculator from anywhere on the page, but shortcuts must
 * never hijack typing inside inputs, textareas, or contenteditable controls.
 * Examples:
 * - Wanted: body key "1", "+", "2", "=" -> expression "1+2" then evaluate.
 * - Not wanted: pressing "=" inside another input should not trigger calculator evaluation.
 */
function handleWindowKeydown(event) {
    if (event.isComposing || isEditableTarget(event.target)) {
        return;
    }

    const token = toKeypadToken(event.key);
    if (token !== null) {
        event.preventDefault();
        appendToken(token);
        expressionInput.value?.focus();
        return;
    }

    if (event.key === 'Backspace') {
        event.preventDefault();
        backspaceExpression();
        expressionInput.value?.focus();
        return;
    }

    if (isEvaluateKey(event.key)) {
        event.preventDefault();

        if (!isEvaluateDisabled.value) {
            evaluateExpression();
        }

        return;
    }

    if (event.key === 'Escape') {
        event.preventDefault();
        clearExpression();
    }
}

/**
 * Convert raw keyboard keys into supported calculator tokens.
 *
 * Why: users often type "x" for multiply, but the parser expects "*".
 * Examples: "x" -> "*", "X" -> "*", "+" -> "+", "a" -> null.
 */
function toKeypadToken(key) {
    if (key === 'x' || key === 'X') {
        return '*';
    }

    return keypadTokenSet.has(key) ? key : null;
}

/**
 * Determine whether a key should trigger evaluation.
 *
 * Why: both Enter and "=" are common "calculate now" shortcuts.
 * Example: key "=" returns true; key "+" returns false.
 */
function isEvaluateKey(key) {
    return key === 'Enter' || key === '=';
}

/**
 * Return true when an event target is a text-editable element.
 *
 * Why: global calculator shortcuts should not interfere with normal typing contexts.
 * Examples:
 * - Wanted ignore targets: INPUT, TEXTAREA, SELECT, contenteditable div.
 * - Wanted handle targets: document body, non-editable buttons, generic containers.
 */
function isEditableTarget(target) {
    if (!(target instanceof HTMLElement)) {
        return false;
    }

    const tagName = target.tagName;
    return target.isContentEditable || tagName === 'INPUT' || tagName === 'TEXTAREA' || tagName === 'SELECT';
}

/**
 * Load tape history from the API and surface load failures in tapeError.
 *
 * Why: list fetch concerns are isolated here so mount and manual reload patterns share one path.
 * Example: successful GET fills `calculations`; network/API failure shows an inline tape error.
 */
async function loadTape() {
    tapeError.value = '';
    isLoadingTape.value = true;

    try {
        calculations.value = await fetchCalculations();
    } catch (error) {
        tapeError.value = String(error.message || error);
    } finally {
        isLoadingTape.value = false;
    }
}

/**
 * Submit the current expression, prepend the created record, then reset input state.
 *
 * Why: optimistic local list update gives immediate feedback without forcing a full reload.
 * Examples:
 * - Wanted: "1+2" -> POST succeeds -> new row appears at top.
 * - Not wanted: duplicate same `id` row after retry; existing row with same id is filtered out.
 */
async function evaluateExpression() {
    formError.value = '';

    if (!trimmedExpression.value) {
        formError.value = 'Enter an expression before evaluating.';
        return;
    }

    let result;
    try {
        result = evaluateCalculatorExpression(trimmedExpression.value);
    } catch (error) {
        formError.value = String(error.message || error);
        return;
    }

    isSubmitting.value = true;

    try {
        const created = await createCalculation(trimmedExpression.value, result);
        // Prepend immediately so the ticker reflects the latest successful operation without reload.
        calculations.value = sortCalculationsNewestFirst([
            created,
            ...calculations.value.filter((item) => item.id === null || item.id !== created.id),
        ]);
        expression.value = '';
        await nextTick();
        expressionInput.value?.focus();
    } catch (error) {
        formError.value = String(error.message || error);
    } finally {
        isSubmitting.value = false;
    }
}

/**
 * Delete one calculation row and remove it locally from the tape.
 *
 * Why: local state mutation after a successful DELETE keeps UI and backend in sync.
 * Example: deleting `id=11` removes only row 11; other rows remain.
 */
async function removeFromTape(calculationId) {
    tapeError.value = '';

    try {
        await deleteCalculation(calculationId);
        calculations.value = calculations.value.filter((item) => item.id !== calculationId);
    } catch (error) {
        tapeError.value = String(error.message || error);
    }
}

/**
 * Clear all calculations for the current session.
 *
 * Why: this maps to a bulk delete endpoint and avoids issuing many single-row requests.
 * Example: on success, tape list becomes empty; on failure, previous rows remain visible.
 */
async function clearTape() {
    tapeError.value = '';
    isClearingTape.value = true;

    try {
        await clearCalculations();
        calculations.value = [];
    } catch (error) {
        tapeError.value = String(error.message || error);
    } finally {
        isClearingTape.value = false;
    }
}
</script>
