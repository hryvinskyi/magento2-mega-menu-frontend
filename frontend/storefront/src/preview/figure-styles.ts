/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * How figures look on the menu. The render adopts these rules itself, so the shop's own style sheets carry nothing of
 * them; they hold only while the menu shows a figure (`data-mm-figures`), and a menu without one looks as the shop
 * draws it.
 *
 * - Under an item of the bar: a dark pill across the bar's edge, above the open panel. It is centred on the item with
 *   its arrow, which stands beside the link the pill belongs to.
 * - On a link of a list and on a tab: a row shaded for `--mm-figure-length` of its width, the figure at its end. The
 *   row of a block reaches 8px past the column on both sides, so its text stays where it was.
 * - On a picture, a card or a banner: a light pill in the picture's corner. A card lays its picture and its texts out
 *   as before, in a grid, so that the pill can share the picture's cell whatever its proportions are.
 *
 * No shade is cast over the page: the render holds nothing but the menu to look at.
 */
export const FIGURE_STYLES = `
.mm[data-mm-figures] {
    --mm-scrim: transparent;
    --mm-figure-shade: rgba(161, 58, 28, .2);
    --mm-figure-rest: transparent;
    --mm-figure-length: 0%;
    --mm-figure-aside: 10px;
    --mm-figure-along: 90deg;
}

.mm[data-mm-figures]:dir(rtl) {
    --mm-figure-aside: -10px;
    --mm-figure-along: 270deg;
}

.mm [data-mm-figure] {
    font: 600 12.5px/1.3 'Source Sans 3', Helvetica, Arial, sans-serif;
    font-variant-numeric: tabular-nums;
    letter-spacing: 0;
    text-transform: none;
    white-space: nowrap;
}

.mm[data-mm-figures] > .mm__bar > .mm__item > .mm__link {
    position: relative;
}

.mm > .mm__bar > .mm__item > .mm__link > [data-mm-figure] {
    position: absolute;
    top: max(100%, 50% + var(--mm-bar-height, 48px) / 2);
    left: 50%;
    z-index: calc(var(--mm-z) + 1);
    padding: 1px 7px;
    border-radius: 10px;
    background: #2c2c2c;
    color: #fff;
    font-size: 12px;
    line-height: 1.4;
    transform: translate(-50%, -9px);
}

.mm > .mm__bar > .mm__item > .mm__link:has(+ .mm__toggle) > [data-mm-figure] {
    left: calc(50% + var(--mm-figure-aside));
}

.mm[data-mm-figures] :is(.mm__list, .mm__links, .mm__tabs) :is(.mm__link, .mm__tab)[data-mm-link] {
    background: linear-gradient(var(--mm-figure-along), var(--mm-figure-shade) var(--mm-figure-length), var(--mm-figure-rest) var(--mm-figure-length));
}

.mm[data-mm-figures] :is(.mm__list, .mm__links) .mm__link > [data-mm-figure] {
    order: 1;
    margin-inline-start: auto;
}

.mm[data-mm-figures] .mm__list .mm__link > [data-mm-figure] {
    padding-inline-start: 16px;
}

.mm[data-mm-figures] .mm__links > li {
    display: flow-root;
}

.mm[data-mm-figures] .mm__links .mm__link[data-mm-link] {
    --mm-figure-rest: rgba(0, 0, 0, .035);
    display: flex;
    align-items: center;
    gap: 8px;
    margin: 1px -8px;
    padding: 5px 8px;
    border-radius: 3px;
}

.mm[data-mm-figures] .mm__links .mm__link > [data-mm-figure] {
    color: var(--mm-ink);
}

.mm[data-mm-figures] .mm__tab .mm__count {
    display: none;
}

.mm .mm__more > [data-mm-figure] {
    margin-inline-start: 14px;
    letter-spacing: inherit;
    line-height: 1.4;
}

.mm[data-mm-figures] :is(.mm__card, .mm__tiles .mm__link) {
    display: grid;
    grid-template-columns: minmax(0, 1fr);
    align-content: start;
}

.mm[data-mm-figures] :is(.mm__card, .mm__tiles .mm__link) > img,
.mm[data-mm-figures] .mm__tiles .mm__link::before {
    grid-area: 1 / 1;
}

.mm[data-mm-figures] .mm__tiles .mm__badge {
    justify-self: start;
}

.mm :is(.mm__card, .mm__tiles .mm__link, .mm__banner) > [data-mm-figure] {
    padding: 2px 7px;
    border-radius: 10px;
    background: rgba(255, 255, 255, .9);
    color: #2c2c2c;
    line-height: 1.4;
}

.mm :is(.mm__card, .mm__tiles .mm__link) > [data-mm-figure] {
    grid-area: 1 / 1;
    place-self: end;
    z-index: 1;
    margin-block-end: 8px;
    margin-inline-end: 8px;
}

.mm .mm__banner > [data-mm-figure] {
    position: absolute;
    top: 10px;
    inset-inline-end: 12px;
}
`;
