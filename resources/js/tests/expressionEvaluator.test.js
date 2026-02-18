import { describe, expect, it } from 'vitest';
import { evaluateCalculatorExpression } from '../utils/expressionEvaluator';

describe('evaluateCalculatorExpression', () => {
    it('evaluates arithmetic and trims floating point noise', () => {
        expect(evaluateCalculatorExpression('0.1 + 0.2')).toBe('0.3');
        expect(evaluateCalculatorExpression('2 / 4')).toBe('0.5');
    });

    it('supports sqrt, exponent, and nested grouping', () => {
        expect(evaluateCalculatorExpression('sqrt((((9*9)/12)+(13-4))*2)^2')).toBe('31.5');
    });

    it('treats exponent as right-associative', () => {
        expect(evaluateCalculatorExpression('2^3^2')).toBe('512');
    });

    it('rejects unsupported characters', () => {
        expect(() => evaluateCalculatorExpression('2 + $3')).toThrow('Expression contains unsupported characters.');
    });

    it('rejects unsupported functions', () => {
        expect(() => evaluateCalculatorExpression('sin(1)')).toThrow('Expression contains unsupported functions.');
    });

    it('rejects division by zero', () => {
        expect(() => evaluateCalculatorExpression('1 / 0')).toThrow('Division by zero is not allowed.');
    });

    it('rejects negative square roots', () => {
        expect(() => evaluateCalculatorExpression('sqrt(-1)')).toThrow('Square root requires a non-negative value.');
    });

    it('rejects malformed expressions', () => {
        expect(() => evaluateCalculatorExpression('1 + * 2')).toThrow('Expression is invalid.');
    });
});
