import { afterEach, beforeEach, describe, expect, it, vi } from 'vitest';
import { enableAutoUnmount, flushPromises, mount } from '@vue/test-utils';
import CalculatorApp from '../components/CalculatorApp.vue';

/**
 * Create a fetch-compatible mocked JSON response.
 *
 * Why: tests need deterministic transport behavior without real network calls.
 * Examples:
 * - `jsonResponse({ data: [] })` simulates a successful JSON API response.
 * - `jsonResponse(undefined, 204)` simulates DELETE with no response body.
 */
function jsonResponse(body, status = 200) {
    return Promise.resolve({
        ok: status >= 200 && status < 300,
        status,
        text: () => Promise.resolve(body === undefined ? '' : JSON.stringify(body)),
    });
}

enableAutoUnmount(afterEach);

describe('CalculatorApp', () => {
    beforeEach(() => {
        // Provide CSRF token so request helpers behave like real browser pages.
        document.head.innerHTML = '<meta name="csrf-token" content="test-token">';
        // Stub fetch globally so each test controls exact API responses.
        vi.stubGlobal('fetch', vi.fn());
    });

    afterEach(() => {
        // Restore globals to keep tests isolated from each other.
        vi.restoreAllMocks();
        document.head.innerHTML = '';
    });

    it('submits an expression successfully and prepends the result', async () => {
        fetch
            .mockResolvedValueOnce(
                jsonResponse({
                    data: [
                        {
                            id: 3,
                            expression: '4+4',
                            result: '8',
                            created_at: '2026-01-01T12:00:00Z',
                        },
                    ],
                }),
            )
            .mockResolvedValueOnce(
                jsonResponse({
                    data: {
                        id: 9,
                        expression: '1+2',
                        result: '3',
                        created_at: '2026-02-01T12:00:00Z',
                    },
                }),
            );

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        await wrapper.get('[data-testid="expression-input"]').setValue('1+2');
        await wrapper.get('[data-testid="calculator-form"]').trigger('submit');
        await flushPromises();

        const secondCall = fetch.mock.calls[1];
        expect(secondCall[0]).toBe('/api/calculations');
        expect(secondCall[1].method).toBe('POST');
        expect(secondCall[1].body).toBe(JSON.stringify({ expression: '1+2', result: '3' }));

        const rows = wrapper.findAll('[data-testid="tape-item"]');
        expect(rows[0].text()).toContain('1+2');
        expect(rows[0].text()).toContain('= 3');
    });

    it('shows inline API errors when submission fails', async () => {
        fetch
            .mockResolvedValueOnce(jsonResponse({ data: [] }))
            .mockResolvedValueOnce(jsonResponse({ message: 'Expression is invalid.' }, 422));

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        await wrapper.get('[data-testid="expression-input"]').setValue('1+2');
        await wrapper.get('[data-testid="calculator-form"]').trigger('submit');
        await flushPromises();

        expect(wrapper.get('[data-testid="form-error"]').text()).toContain('Expression is invalid.');
    });

    it('shows local parser errors without sending create requests', async () => {
        fetch.mockResolvedValueOnce(jsonResponse({ data: [] }));

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        await wrapper.get('[data-testid="expression-input"]').setValue('1+*2');
        await wrapper.get('[data-testid="calculator-form"]').trigger('submit');
        await flushPromises();

        expect(fetch.mock.calls).toHaveLength(1);
        expect(wrapper.get('[data-testid="form-error"]').text()).toContain('Expression is invalid.');
    });

    it('supports calculator keyboard controls outside the input', async () => {
        fetch
            .mockResolvedValueOnce(jsonResponse({ data: [] }))
            .mockResolvedValueOnce(
                jsonResponse({
                    data: {
                        id: 20,
                        expression: '1+2',
                        result: '3',
                        created_at: '2026-02-18T12:00:00Z',
                    },
                }),
            );

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        document.body.dispatchEvent(new KeyboardEvent('keydown', { key: '1', bubbles: true, cancelable: true }));
        document.body.dispatchEvent(new KeyboardEvent('keydown', { key: '+', bubbles: true, cancelable: true }));
        document.body.dispatchEvent(new KeyboardEvent('keydown', { key: '2', bubbles: true, cancelable: true }));
        await flushPromises();

        expect(wrapper.get('[data-testid="expression-input"]').element.value).toBe('1+2');

        document.body.dispatchEvent(new KeyboardEvent('keydown', { key: '=', bubbles: true, cancelable: true }));
        await flushPromises();

        expect(fetch.mock.calls).toHaveLength(2);
        const secondCall = fetch.mock.calls[1];
        expect(secondCall[0]).toBe('/api/calculations');
        expect(secondCall[1].method).toBe('POST');
        expect(secondCall[1].body).toBe(JSON.stringify({ expression: '1+2', result: '3' }));
    });

    it('clears input with Escape keyboard shortcut', async () => {
        fetch.mockResolvedValueOnce(jsonResponse({ data: [] }));

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        const input = wrapper.get('[data-testid="expression-input"]');
        await input.setValue('99*3');
        await input.trigger('keydown', { key: 'Escape' });

        expect(input.element.value).toBe('');
    });

    it('deletes a single ticker tape row', async () => {
        fetch
            .mockResolvedValueOnce(
                jsonResponse({
                    data: [
                        {
                            id: 11,
                            expression: '7*6',
                            result: '42',
                            created_at: '2026-02-10T12:00:00Z',
                        },
                        {
                            id: 7,
                            expression: '3+3',
                            result: '6',
                            created_at: '2026-02-01T12:00:00Z',
                        },
                    ],
                }),
            )
            .mockResolvedValueOnce(jsonResponse(undefined, 204));

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        await wrapper.get('[data-testid="delete-calculation-11"]').trigger('click');
        await flushPromises();

        const secondCall = fetch.mock.calls[1];
        expect(secondCall[0]).toBe('/api/calculations/11');
        expect(secondCall[1].method).toBe('DELETE');
        expect(wrapper.text()).not.toContain('7*6');
        expect(wrapper.text()).toContain('3+3');
    });

    it('clears the ticker tape list', async () => {
        fetch
            .mockResolvedValueOnce(
                jsonResponse({
                    data: [
                        {
                            id: 4,
                            expression: '9-2',
                            result: '7',
                            created_at: '2026-02-10T12:00:00Z',
                        },
                    ],
                }),
            )
            .mockResolvedValueOnce(jsonResponse(undefined, 204));

        const wrapper = mount(CalculatorApp);
        await flushPromises();

        await wrapper.get('[data-testid="clear-all-button"]').trigger('click');
        await flushPromises();

        const secondCall = fetch.mock.calls[1];
        expect(secondCall[0]).toBe('/api/calculations');
        expect(secondCall[1].method).toBe('DELETE');
        expect(wrapper.text()).toContain('No calculations yet.');
    });
});
