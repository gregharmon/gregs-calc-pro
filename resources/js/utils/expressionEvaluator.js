const MAX_EXPRESSION_LENGTH = 255;
const NORMALIZED_SCALE = 12;
const ZERO_EPSILON = 1e-12;

/**
 * Evaluate a calculator expression on the client and return a normalized numeric string.
 */
export function evaluateCalculatorExpression(rawExpression) {
    const expression = String(rawExpression ?? '').trim();

    if (!expression) {
        throw new Error('Enter an expression before evaluating.');
    }

    if (expression.length > MAX_EXPRESSION_LENGTH) {
        throw new Error(`Expression must be ${MAX_EXPRESSION_LENGTH} characters or fewer.`);
    }

    const tokens = tokenize(expression);
    const parser = createParser(tokens);
    const value = parseExpression(parser);

    if (!parser.isAtEnd()) {
        throw new Error('Expression is invalid.');
    }

    return normalizeResult(value);
}

function createParser(tokens) {
    return {
        tokens,
        index: 0,
        current() {
            return this.tokens[this.index];
        },
        advance() {
            const token = this.tokens[this.index];
            this.index += 1;
            return token;
        },
        isAtEnd() {
            return this.index >= this.tokens.length;
        },
    };
}

function parseExpression(parser) {
    let value = parseTerm(parser);

    while (matchOperator(parser, '+') || matchOperator(parser, '-')) {
        const operator = parser.tokens[parser.index - 1].value;
        const nextValue = parseTerm(parser);
        value = operator === '+' ? checkedAdd(value, nextValue) : checkedSubtract(value, nextValue);
    }

    return value;
}

function parseTerm(parser) {
    let value = parseUnary(parser);

    while (matchOperator(parser, '*') || matchOperator(parser, '/')) {
        const operator = parser.tokens[parser.index - 1].value;
        const nextValue = parseUnary(parser);
        value = operator === '*' ? checkedMultiply(value, nextValue) : checkedDivide(value, nextValue);
    }

    return value;
}

function parseUnary(parser) {
    if (matchOperator(parser, '+')) {
        return parseUnary(parser);
    }

    if (matchOperator(parser, '-')) {
        return checkedNegate(parseUnary(parser));
    }

    return parsePower(parser);
}

function parsePower(parser) {
    const base = parsePrimary(parser);

    if (!matchOperator(parser, '^')) {
        return base;
    }

    const exponent = parseUnary(parser);
    return checkedPow(base, exponent);
}

function parsePrimary(parser) {
    const token = parser.current();
    if (!token) {
        throw new Error('Expression is invalid.');
    }

    if (token.type === 'number') {
        parser.advance();
        return token.value;
    }

    if (token.type === 'identifier') {
        return parseFunctionCall(parser);
    }

    if (token.type === 'leftParen') {
        parser.advance();
        const value = parseExpression(parser);
        expect(parser, 'rightParen');
        return value;
    }

    throw new Error('Expression is invalid.');
}

function parseFunctionCall(parser) {
    const functionToken = parser.advance();
    if (functionToken.value !== 'sqrt') {
        throw new Error('Expression contains unsupported functions.');
    }

    expect(parser, 'leftParen');
    const argument = parseExpression(parser);
    expect(parser, 'rightParen');

    if (argument < 0) {
        throw new Error('Square root requires a non-negative value.');
    }

    return ensureFinite(Math.sqrt(argument));
}

function expect(parser, tokenType) {
    const token = parser.current();
    if (!token || token.type !== tokenType) {
        throw new Error('Expression is invalid.');
    }

    parser.advance();
}

function matchOperator(parser, expectedOperator) {
    const token = parser.current();
    if (!token || token.type !== 'operator' || token.value !== expectedOperator) {
        return false;
    }

    parser.advance();
    return true;
}

function tokenize(expression) {
    const tokens = [];
    let index = 0;

    while (index < expression.length) {
        const character = expression[index];

        if (isWhitespace(character)) {
            index += 1;
            continue;
        }

        if (isDigit(character) || isDecimalStart(expression, index)) {
            const [numberValue, nextIndex] = readNumberToken(expression, index);
            tokens.push({ type: 'number', value: numberValue });
            index = nextIndex;
            continue;
        }

        if (isLetter(character)) {
            const [identifier, nextIndex] = readIdentifierToken(expression, index);
            tokens.push({ type: 'identifier', value: identifier.toLowerCase() });
            index = nextIndex;
            continue;
        }

        if (isOperator(character)) {
            tokens.push({ type: 'operator', value: character });
            index += 1;
            continue;
        }

        if (character === '(') {
            tokens.push({ type: 'leftParen', value: character });
            index += 1;
            continue;
        }

        if (character === ')') {
            tokens.push({ type: 'rightParen', value: character });
            index += 1;
            continue;
        }

        throw new Error('Expression contains unsupported characters.');
    }

    return tokens;
}

function readNumberToken(expression, startIndex) {
    let index = startIndex;
    let hasDecimal = false;

    while (index < expression.length) {
        const character = expression[index];

        if (character === '.') {
            if (hasDecimal) {
                break;
            }

            hasDecimal = true;
            index += 1;
            continue;
        }

        if (!isDigit(character)) {
            break;
        }

        index += 1;
    }

    const token = expression.slice(startIndex, index);
    if (token === '.' || token === '') {
        throw new Error('Expression is invalid.');
    }

    const numericValue = Number(token);
    if (!Number.isFinite(numericValue)) {
        throw new Error('Expression result is out of range.');
    }

    return [numericValue, index];
}

function readIdentifierToken(expression, startIndex) {
    let index = startIndex;

    while (index < expression.length && isLetter(expression[index])) {
        index += 1;
    }

    return [expression.slice(startIndex, index), index];
}

function normalizeResult(value) {
    const clampedValue = Math.abs(value) < ZERO_EPSILON ? 0 : value;
    ensureFinite(clampedValue);

    const fixed = clampedValue.toFixed(NORMALIZED_SCALE);
    const trimmed = fixed.includes('.') ? fixed.replace(/\.?0+$/, '') : fixed;

    return trimmed === '' || trimmed === '-0' ? '0' : trimmed;
}

function checkedAdd(left, right) {
    return ensureFinite(left + right);
}

function checkedSubtract(left, right) {
    return ensureFinite(left - right);
}

function checkedMultiply(left, right) {
    return ensureFinite(left * right);
}

function checkedDivide(left, right) {
    if (right === 0) {
        throw new Error('Division by zero is not allowed.');
    }

    return ensureFinite(left / right);
}

function checkedPow(left, right) {
    return ensureFinite(Math.pow(left, right));
}

function checkedNegate(value) {
    return ensureFinite(-value);
}

function ensureFinite(value) {
    if (!Number.isFinite(value)) {
        throw new Error('Expression result is out of range.');
    }

    return value;
}

function isWhitespace(character) {
    return character === ' ' || character === '\t' || character === '\n' || character === '\r';
}

function isDigit(character) {
    return character >= '0' && character <= '9';
}

function isLetter(character) {
    return (character >= 'a' && character <= 'z') || (character >= 'A' && character <= 'Z');
}

function isOperator(character) {
    return character === '+' || character === '-' || character === '*' || character === '/' || character === '^';
}

function isDecimalStart(expression, index) {
    return expression[index] === '.' && isDigit(expression[index + 1] ?? '');
}
