/**
 * Copyright (c) 2026. Volodymyr Hryvinskyi. All rights reserved.
 * Author: Volodymyr Hryvinskyi <volodymyr@hryvinskyi.com>
 * GitHub: https://github.com/hryvinskyi
 */

/**
 * The script of the page of a search's results: it tells the shop which words were searched and on which of its
 * pages. The tag that loads it carries what it needs; nothing else on the page knows of it.
 */
import { reportSearch } from './adapters/searches.ts';

reportSearch(window);
