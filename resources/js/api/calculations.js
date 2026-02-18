const API_ENDPOINT = '/api/calculations';

/**
 * Fetch calculation history for the current session.
 *
 * Why: keeps list retrieval logic centralized and normalized before UI consumption.
 * Example: supports both `{ data: [...] }` and raw `[...]` payload shapes.
 */
export async function fetchCalculations() {
    const payload = await requestJson(API_ENDPOINT);
    return toCalculationList(payload);
}

/**
 * Create a new calculation row from an expression/result pair.
 *
 * Why: the frontend evaluates expressions and sends storage-ready records.
 * Example: expression `"1+2"` with result `"3"` sends `{ "expression": "1+2", "result": "3" }`.
 */
export async function createCalculation(expression, result) {
    const payload = await requestJson(API_ENDPOINT, {
        method: 'POST',
        body: JSON.stringify({ expression, result }),
    });

    return toSingleCalculation(payload);
}

/**
 * Delete a single calculation by id.
 *
 * Why: keeps row-delete transport details out of UI components.
 * Example: id `11` requests `DELETE /api/calculations/11`.
 */
export async function deleteCalculation(calculationId) {
    await requestJson(`${API_ENDPOINT}/${calculationId}`, {
        method: 'DELETE',
    });
}

/**
 * Delete all calculations for the current session.
 *
 * Why: provides one call path for "Clear All" behavior.
 * Example: sends `DELETE /api/calculations` and expects no payload (204 is valid).
 */
export async function clearCalculations() {
    await requestJson(API_ENDPOINT, {
        method: 'DELETE',
    });
}

/**
 * Sort calculations newest-first using timestamp, then id fallback.
 *
 * Why: backend payloads may omit/format timestamps inconsistently; id fallback preserves a stable
 * "latest first" ordering when timestamps are missing.
 * Examples:
 * - Wanted: newer `createdAt` appears first.
 * - Fallback: if `createdAt` missing, higher numeric id appears first.
 */
export function sortCalculationsNewestFirst(calculations) {
    // Some payloads may omit timestamps; using numeric ids keeps a stable newest-first fallback.
    return [...calculations].sort((left, right) => getSortScore(right) - getSortScore(left));
}

/**
 * Perform a JSON request with shared headers and normalized error handling.
 *
 * Why: centralizing request behavior keeps API helpers thin and error messages consistent.
 * Examples:
 * - Wanted: 200 JSON body -> parsed object.
 * - Wanted: 204 empty body -> null payload, still treated as success.
 * - Not wanted: raw backend error object bubbling to UI unchanged.
 */
async function requestJson(url, options = {}) {
    const response = await fetch(url, {
        method: 'GET',
        ...options,
        headers: {
            Accept: 'application/json',
            ...getOptionalBodyHeader(options.body),
            ...getCsrfHeader(),
            ...(options.headers ?? {}),
        },
    });

    // Collection deletes commonly return 204 with no payload.
    const text = await response.text();
    const payload = parseJsonPayload(text);

    if (!response.ok) {
        throw new Error(getErrorMessage(payload, response.status));
    }

    return payload;
}

/**
 * Add JSON content header only when a request body exists.
 *
 * Why: avoids sending misleading `Content-Type` on body-less GET/DELETE requests.
 * Example: POST body -> `{ "Content-Type": "application/json" }`; no body -> `{}`.
 */
function getOptionalBodyHeader(body) {
    return body ? { 'Content-Type': 'application/json' } : {};
}

/**
 * Include Laravel CSRF token header when present in the document head.
 *
 * Why: protects state-changing requests in session-backed apps.
 * Example: meta token present -> `{ "X-CSRF-TOKEN": "..." }`; missing token -> `{}`.
 */
function getCsrfHeader() {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
    return token ? { 'X-CSRF-TOKEN': token } : {};
}

/**
 * Parse JSON safely from response text.
 *
 * Why: DELETE 204 and non-JSON responses should not throw parsing errors in transport layer.
 * Example: empty text -> null; malformed text -> null (caller handles status separately).
 */
function parseJsonPayload(text) {
    if (!text) {
        return null;
    }

    try {
        return JSON.parse(text);
    } catch {
        return null;
    }
}

/**
 * Normalize a list payload into validated calculation records.
 *
 * Why: backend/frontend contracts can drift; this function drops malformed items before UI render.
 * Examples:
 * - Wanted record: has non-empty `expression` and `result`.
 * - Not wanted record: missing `result` -> filtered out.
 */
function toCalculationList(payload) {
    const records = Array.isArray(payload) ? payload : Array.isArray(payload?.data) ? payload.data : [];

    const normalized = records
        .map((record) => normalizeCalculation(record))
        .filter((record) => record !== null);

    return sortCalculationsNewestFirst(normalized);
}

/**
 * Normalize a single-record payload and enforce presence.
 *
 * Why: create endpoints should return exactly one usable record for immediate UI insertion.
 * Example: `{ data: {...} }` is accepted; `{ data: null }` throws a clear client error.
 */
function toSingleCalculation(payload) {
    const record = normalizeCalculation(payload?.data ?? payload);
    if (record !== null) {
        return record;
    }

    throw new Error('Calculator API returned an unexpected response.');
}

/**
 * Convert unknown record shape into the UI's calculation object contract.
 *
 * Why: explicit normalization keeps rendering code simple and resilient to minor payload changes.
 * Example output: `{ id, expression, result, createdAt }`; invalid records return null.
 */
function normalizeCalculation(record) {
    if (!record || typeof record !== 'object') {
        return null;
    }

    const expression = stringifyField(record.expression);
    const result = stringifyField(record.result);

    if (expression === '' || result === '') {
        return null;
    }

    return {
        id: record.id ?? null,
        expression,
        result,
        createdAt: record.created_at ?? record.createdAt ?? null,
    };
}

/**
 * Safely coerce a field to string for display.
 *
 * Why: UI rendering expects strings; null/undefined should map to empty string sentinel.
 * Example: `42` -> `"42"`, `null` -> `""`.
 */
function stringifyField(value) {
    if (value === undefined || value === null) {
        return '';
    }

    return String(value);
}

/**
 * Produce a sortable "newness" score from timestamp or id.
 *
 * Why: timestamp-first ordering is preferred, but numeric id fallback keeps ordering deterministic.
 * Example: valid `createdAt` wins; otherwise id `20` sorts before id `9`.
 */
function getSortScore(calculation) {
    const createdAt = calculation.createdAt ? Date.parse(calculation.createdAt) : Number.NaN;
    if (Number.isFinite(createdAt)) {
        return createdAt;
    }

    const numericId = Number(calculation.id);
    return Number.isFinite(numericId) ? numericId : 0;
}

/**
 * Build a human-friendly error message from API payload/status.
 *
 * Why: callers need one message string rather than branching on many backend error formats.
 * Examples:
 * - Validation payload with `errors` -> first validation message.
 * - Payload with `message` -> that message.
 * - 422 with no payload -> default "Calculation payload is invalid."
 */
function getErrorMessage(payload, status) {
    const validationMessage = getValidationMessage(payload?.errors);
    if (validationMessage) {
        return validationMessage;
    }

    if (payload?.message) {
        return payload.message;
    }

    if (status === 422) {
        return 'Calculation payload is invalid.';
    }

    return 'Unable to complete the request.';
}

/**
 * Extract the first available validation message from Laravel-style error bags.
 *
 * Why: surfacing one clear message is better UX than dumping entire nested error objects.
 * Example: `{ expression: ["The expression contains unsupported characters."] }`
 * returns that first string.
 */
function getValidationMessage(errors) {
    if (!errors || typeof errors !== 'object') {
        return '';
    }

    const firstFieldErrors = Object.values(errors).find((fieldErrors) => Array.isArray(fieldErrors) && fieldErrors.length > 0);
    return firstFieldErrors ? String(firstFieldErrors[0]) : '';
}
