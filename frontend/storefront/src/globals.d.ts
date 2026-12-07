/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The globals the entries meet in a page: a module loader's `define`, which hands the factory the modules named as
 * dependencies, and the namespace the core sets without one.
 */
import type { start } from './main.ts';

declare global {
    var define: (
        ((dependencies: readonly string[], factory: (...modules: unknown[]) => unknown) => void)
        & { readonly amd?: unknown }
    ) | undefined;

    interface Window {
        hryvinskyiMegaMenu?: { readonly start: typeof start };
    }
}

export {};
