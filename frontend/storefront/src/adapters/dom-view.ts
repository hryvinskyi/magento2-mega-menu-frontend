/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The menu shown through the attributes of the server-written markup. The script writes no markup of its own and
 * no wording: the texts a control reads out come from its `data-mm-show` and `data-mm-hide`, and the styles read
 * the state from `aria-expanded`, `data-mm-open`, `data-mm-screen`, `data-mm-drawer` and `data-mm-loading`.
 */
import type { MenuView } from '../application/ports.ts';
import { leadsToPage, leadsWhereMarked } from '../domain/current-page.ts';
import type { DomDrawer } from './dom-drawer.ts';
import { CONTROL, partById, TOGGLE } from './dom-parts.ts';
import { showTab } from './dom-tabs.ts';

/** The controls of a panel's head, one of which may hold the focus while its panel is filled. */
const HEAD_CONTROLS = ['.mm__back', '.mm__close', '.mm__all'];

/** Sets `name` to `value` on `element` when `on`, and removes it otherwise. */
function mark(element: Element | null, name: string, on: boolean, value = ''): void {
    if (on) {
        element?.setAttribute(name, value);
        return;
    }
    element?.removeAttribute(name);
}

export function domView(nav: HTMLElement, drawer: DomDrawer): MenuView<HTMLElement> {
    const document = nav.ownerDocument;
    let shownScreen: string | null = null;
    const controls = (): HTMLElement[] => Array.from(nav.querySelectorAll<HTMLElement>(CONTROL));
    const controlOf = (submenu: string): HTMLElement | undefined =>
        controls().find((control) => control.getAttribute('aria-controls') === submenu);
    /**
     * What the links the server marked as the current page lead to, read before the script marks anything. When it
     * marked some, a link is current when it leads where they lead, as the server decides for the submenus it
     * writes with the page; when it marked none, a link is current when its address is the page's.
     */
    const markedTargets = new Set(
        Array.from(nav.querySelectorAll('a[aria-current]'), (link) => link.getAttribute('data-mm-target')).filter(
            (target): target is string => target !== null && target !== ''
        )
    );
    const markedByServer = nav.querySelector('a[aria-current]') !== null;
    const isCurrent: (link: HTMLAnchorElement) => boolean = markedByServer
        ? (link) => leadsWhereMarked(link.getAttribute('data-mm-target'), markedTargets)
        : (link) => !link.getAttribute('href')?.startsWith('#') && leadsToPage(link.href, document.URL);

    return {
        show(open, screen) {
            for (const control of controls()) {
                const submenu = control.getAttribute('aria-controls');
                const on = submenu !== null && open.includes(submenu);
                control.setAttribute('aria-expanded', String(on));
                const label = control.querySelector<HTMLElement>('[data-mm-show][data-mm-hide]');
                const text = on ? label?.dataset['mmHide'] : label?.dataset['mmShow'];
                if (label && text !== undefined) {
                    label.textContent = text;
                }
                const item = control.closest('.mm__item');
                mark(item, 'data-mm-open', on);
                if (!on) {
                    item?.removeAttribute('data-mm-restored');
                }
                mark(item, 'data-mm-screen', submenu !== null && submenu === screen);
            }
            if (screen !== shownScreen) {
                shownScreen = screen;
                drawer.toTop();
            }
        },
        drawer(open) {
            mark(nav, 'data-mm-drawer', open, 'open');
            drawer.show(open);
        },
        focusControl(submenu) {
            controlOf(submenu)?.focus();
        },
        focusScreen(submenu) {
            partById(nav, submenu)?.querySelector<HTMLElement>('.mm__back')?.focus();
        },
        focusDrawer: drawer.focusInside,
        focusOpener: drawer.focusOpener,
        rowsOpenWhole(on) {
            for (const toggle of Array.from(nav.querySelectorAll(TOGGLE))) {
                const link = Array.from(toggle.parentElement?.children ?? []).find((part) => part.matches('a.mm__link'));
                mark(link ?? null, 'tabindex', on, '-1');
                mark(link ?? null, 'aria-hidden', on, 'true');
            }
        },
        leadsOn: (submenu) => !!partById(nav, submenu)?.querySelector('.mm__all'),
        keepInSight(submenu) {
            controlOf(submenu)?.scrollIntoView({ block: 'nearest' });
        },
        selectTab: (id, focus) => showTab(nav, id, focus),
        loading(on) {
            mark(nav, 'data-mm-loading', on);
        },
        insert(html) {
            // The answer is the shop's own markup from its own origin, written by the same templates as the page.
            // A script element in it is never run: markup parsed this way is inert.
            const template = document.createElement('template');
            template.innerHTML = html;
            const filled: HTMLElement[] = [];
            for (const part of Array.from(template.content.children)) {
                const panel = partById(nav, part.getAttribute('data-mm-for') ?? '');
                if (panel !== null) {
                    const focused = panel.contains(document.activeElement) ? document.activeElement : null;
                    const held = HEAD_CONTROLS.find((control) => focused?.matches(control));
                    panel.replaceChildren(...Array.from(part.childNodes));
                    panel.removeAttribute('data-mm-empty');
                    filled.push(panel);
                    if (held !== undefined) {
                        panel.querySelector<HTMLElement>(held)?.focus();
                    }
                }
            }
            return filled;
        },
        markCurrentPage() {
            for (const link of Array.from(nav.querySelectorAll<HTMLAnchorElement>('a[href]'))) {
                if (isCurrent(link)) {
                    link.setAttribute('aria-current', 'page');
                }
            }
        },
    };
}
