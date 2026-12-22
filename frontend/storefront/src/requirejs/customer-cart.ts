/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The shop's private cart data on a theme built on the platform's own script library. The library keeps the data of
 * each visitor in the browser, asks the shop for it when it is out of date and hands it out by the name of a section,
 * so the number on the bag is the visitor's own on a page that is the same for everybody.
 */

/** Asks the module loader for modules by name. */
export type Load = (modules: readonly string[], ready: (...loaded: readonly unknown[]) => void) => void;

const CUSTOMER_DATA = 'Magento_Customer/js/customer-data';
const SECTION = 'cart';

/** A section's data as the library keeps it: read by calling it, and told of on each change. */
interface Section {
    (): unknown;
    subscribe(told: (data: unknown) => void): unknown;
}

const nothing = (): void => undefined;

const isSection = (value: unknown): value is Section =>
    typeof value === 'function' && 'subscribe' in value && typeof value.subscribe === 'function';

const isStore = (value: unknown): value is { get(section: string): unknown } =>
    typeof value === 'object' && value !== null && 'get' in value && typeof value.get === 'function';

const isDisposable = (value: unknown): value is { dispose(): void } =>
    typeof value === 'object' && value !== null && 'dispose' in value && typeof value.dispose === 'function';

/** Tells `told` the cart's data as soon as the library is there and on each change; returns what stops it. */
export function watchCart(load: Load, told: (cart: unknown) => void): () => void {
    let stopped = false;
    let unsubscribe = nothing;
    load([CUSTOMER_DATA], (store) => {
        const section = !stopped && isStore(store) ? store.get(SECTION) : undefined;
        if (!isSection(section)) {
            return;
        }
        told(section());
        const following = section.subscribe(told);
        unsubscribe = () => {
            if (isDisposable(following)) {
                following.dispose();
            }
        };
    });

    return () => {
        stopped = true;
        unsubscribe();
    };
}
