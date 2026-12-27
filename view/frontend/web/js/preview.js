/*! Built from frontend/storefront by npm run build: edit the sources, not this file. */
"use strict";(()=>{function Ee(e,t){let n=new Map;for(let r of e){let o=t(r);n.set(o,[...n.get(o)??[],r])}return n}function Et(e,t){let n=e.ownerDocument.createComment("");e.replaceWith(n),t.replaceWith(e),n.replaceWith(t)}function $(e,t){let n=o=>o.outerHTML,r=Ee(e.querySelectorAll("img"),n);for(let o of t.querySelectorAll("img")){let i=r.get(n(o))?.shift();i&&Et(i,o)}}function K(e,t){let n=o=>`${o.closest(`[${t}]`)?.getAttribute(t)??""} ${o.classList[0]??""}`,r=[e,...e.querySelectorAll("*")].filter(({scrollTop:o,scrollLeft:i})=>o!==0||i!==0).map(o=>({name:n(o),top:o.scrollTop,left:o.scrollLeft}));return o=>{let i=Ee([o,...o.querySelectorAll("*")],n);for(let{name:l,top:m,left:g}of r){let f=i.get(l)?.[0];f&&(f.scrollTop=m,f.scrollLeft=g)}}}function j(e){e.addEventListener("click",t=>{t.target instanceof Element&&t.target.closest("a[href]")!==null&&t.preventDefault()}),e.addEventListener("submit",t=>t.preventDefault());for(let t of e.querySelectorAll("form"))t.submit=()=>{}}var U="draft",vt=e=>typeof e=="object"&&e!==null&&!Array.isArray(e);function I(e,t){let n=e.querySelector(`script[type="application/json"][${t}]`)?.textContent??"";try{return JSON.parse(n)}catch{return null}}function G(e,t){let n=I(e,t.settings);if(!vt(n))return null;let{editorOrigin:r,fragmentAddress:o,expired:i,...l}=n;return r!==e.querySelector(`script[${t.origin}]`)?.getAttribute(t.origin)||!(o===null||typeof o=="string")||typeof i!="boolean"?null:{fragmentAddress:o,expired:i,own:l}}var M=e=>new URL(e.URL).searchParams.get(U)||null;var xt=1e4,kt=410;function St(e,t){if(e.document.visibilityState==="hidden"){t();return}e.requestAnimationFrame(t)}function Mt(e,t,n){let r=t===null?null:new URL(t,e.location.href);return r===null||r.origin!==e.location.origin?null:(r.searchParams.set(U,n),r.href)}async function At(e,t,n,r){if(t===null)return{outcome:"refused"};let o=await e.fetch(t,{mode:"same-origin",redirect:"error",cache:"no-store",signal:r,headers:{Accept:"application/json"}});if(!o.ok)return{outcome:o.status===kt?"expired":"refused"};let i=n(await o.json());return i===null?{outcome:"refused"}:{fragment:i}}function V(e,t){let{openedWith:n}=t,r,o=()=>r?.abort();e.addEventListener("pagehide",o);function i(m){try{return t.swap(m)}catch{return!1}}function l(m){if(o(),m===n&&t.stillShown()){t.drawn(m,"shown");return}let g=new AbortController;r=g;let f=AbortSignal.timeout(xt),d=c=>{g.signal.aborted||(g.abort(),t.drawn(m,c))},p=()=>d("refused");f.addEventListener("abort",p,{once:!0,signal:g.signal});let u=AbortSignal.any([g.signal,f]);At(e,Mt(e,t.address,m),t.parse,u).then(c=>{if("outcome"in c){d(c.outcome);return}f.removeEventListener("abort",p),St(e,()=>{if(g.signal.aborted)return;let h=i(c.fragment);n=h?null:n,d(h?"shown":"refused")})}).catch(p)}return{show:l,cancel:o}}function _t(e){let{scrollingElement:t,defaultView:n}=e.ownerDocument;for(let r=e.parentElement;r!==null&&r!==t;r=r.parentElement)if(r.scrollHeight>r.clientHeight&&/auto|scroll/.test(n?.getComputedStyle(r).overflowY??""))return r;return t}function z(e){let t=_t(e);if(t===null||e.getClientRects().length===0)return!1;let n=t===e.ownerDocument.scrollingElement?0:t.getBoundingClientRect().top,{top:r,bottom:o}=e.getBoundingClientRect(),i=r-40-n,l=o+40-n-t.clientHeight;return i<0?t.scrollTop=l+t.scrollTop<=0?0:t.scrollTop+i:l>0&&(t.scrollTop+=Math.min(i,l)),!0}function Pt({selected:e,label:t}){return{mark(n,r){if(n.setAttribute(e,""),r!==""){let o=n.ownerDocument.createElement("span");o.setAttribute(t,""),o.textContent=r,n.append(o)}},clear(n){n.querySelectorAll(`[${e}]`).forEach(r=>r.removeAttribute(e)),n.querySelectorAll(`[${t}]`).forEach(r=>r.remove())}}}var Lt=e=>e.filter(t=>!e.some(n=>n!==t&&n.contains(t)));function Y(e,t,n={}){let r=n.marking??Pt(t),o=n.placesOf??((u,c)=>Array.from(u.querySelectorAll(`[${t.part}]`)).filter(h=>h.getAttribute(t.part)===c)),i="edit",l=null,m=!1,g=()=>i==="edit";function f(u){if(u.toggleAttribute(t.edit,g()),u.toggleAttribute(t.try,!g()),r.clear(u),l!==null&&g())for(let c of Lt(o(u,l.partId)))r.mark(c,l.label)}function d(){let u=e(),c=m&&g()&&u!==null&&l!==null?o(u,l.partId)[0]:void 0;c!==void 0&&z(c)&&(m=!1)}function p(){let u=e();u!==null&&f(u)}return{inEdit:g,dress:f,look:d,outline(u,c){m=u!==l?.partId||m,l=u===null?null:{partId:u,label:c},p(),d()},turn(u){return u===i?!1:(i=u,p(),!0)}}}function J(e,t,n){let r=e.querySelector(`script[${n}]`)?.getAttribute(n)??"",o=e.defaultView;return r===""||r==="*"||o===null?null:{tell:i=>t.postMessage(i,r),listen:i=>o.addEventListener("message",l=>{l.source===t&&l.origin===r&&i(l.data)})}}function Q(e,t,n){let r=!1;return()=>{r||(r=!0,e.tell(t.ready()),n!==null&&e.tell(t.drawn(n,"expired")))}}function A(e){if(!Array.isArray(e))return null;let t=e,n=t.filter(r=>typeof r=="string");return n.length===t.length?n:null}function X(e){let t;return n=>{let{previous:r,next:o,styles:i}=n,l=[...e.adoptedStyleSheets];e.adoptedStyleSheets=[...l,i];try{n.prepare?.(),r.replaceWith(o),n.settle?.()}catch{e.adoptedStyleSheets=l;let m=o.isConnected;return m&&o.replaceWith(r),n.putBack?.(m),!1}return e.adoptedStyleSheets=[...l.filter(m=>m!==t),i],t=i,!0}}var Z="nav[data-mm-bottom]";function ve(e,t){let n=e.querySelector(Z),r=n?.parentElement??e.body,o=n?.nextSibling??null;return n?.remove(),t&&r.insertBefore(t,o),()=>{t?.remove(),n&&r.insertBefore(n,o)}}var Ot=".mm__toggle",xe=`${Ot},.mm__link--toggle`,ee=".mm__bar > .mm__item";var E='[role="tab"]';function te(e,t){let n=e.ownerDocument.getElementById(t);return n!==null&&e.contains(n)?n:null}var Ht=".mm__col[data-mm-part]",It=".mm__block--nothing",Ft="[data-mm-add]",ne="mm__link--toggle",ke=e=>Array.from(e.querySelectorAll(Ht)).filter(t=>t.childElementCount===0);function F(e){let t=e.ownerDocument.createComment("");return e.replaceWith(t),()=>t.replaceWith(e)}function Dt(e){let t=["aria-expanded","aria-controls"].map(n=>[n,e.getAttribute(n)]);return t.forEach(([n])=>e.removeAttribute(n)),e.classList.remove(ne),()=>{t.forEach(([n,r])=>r!==null&&e.setAttribute(n,r)),e.classList.add(ne)}}function Rt(e){let t=Array.from(e.parentElement?.children??[]).find(n=>n.matches(xe));return[...t?[t.classList.contains(ne)?Dt(t):F(t)]:[],F(e)]}function Ct(e){let t=Array.from(e.querySelectorAll(It),F);for(let n of ke(e)){let r=n.closest("[data-mm-panel]"),o=n.parentElement;t.unshift(F(n)),r&&o?.parentElement===r&&o.childElementCount===0&&t.unshift(...Rt(r).reverse())}return()=>t.forEach(n=>n())}function Se(e,t){let n=new WeakMap,r=e.querySelector('template[data-mm-glyph="add"]');return{offer(o){n.get(o)?.(),n.delete(o);for(let i of ke(o)){let l=e.createElement("button");l.type="button",l.setAttribute("data-mm-add",""),r&&l.append(r.content.cloneNode(!0)),l.append(t),i.append(l)}},leaveOut(o){n.has(o)||(o.querySelectorAll(Ft).forEach(i=>i.remove()),n.set(o,Ct(o)))}}}var y="hryvinskyi:mega-menu-preview";var Bt=["edit","try"],_e=()=>({channel:y,type:"ready"}),Pe=e=>({channel:y,type:"partClicked",partId:e}),oe=(e,t)=>({channel:y,type:"submenuShown",...Ie(e,t)}),Le=e=>({channel:y,type:"partsHidden",partIds:[...e]}),Oe=e=>({channel:y,type:"addBlockAsked",columnId:e});function P(e,t,n){if(t==="shown"&&Ut(n)){let{viewport:r,width:o}=n;return{channel:y,type:"drawn",token:e,outcome:t,barRoom:{viewport:r,width:o}}}return{channel:y,type:"drawn",token:e,outcome:t}}var He=e=>({channel:y,type:"barItemPicked",key:e}),Nt=e=>({channel:y,type:"show",token:e}),qt=()=>({channel:y,type:"cancel"}),Wt=(e,t)=>({channel:y,type:"open",...Ie(e,t)}),$t=(e,t)=>({channel:y,type:"outline",partId:e,label:t}),Kt=e=>({channel:y,type:"mode",mode:e}),Me=e=>e.view==="part"?{channel:y,type:"phone",view:"part",partId:e.partId}:{channel:y,type:"phone",view:e.view},jt=(e,t)=>({channel:y,type:"figures",open:e,entries:t.map(({top:n,link:r,text:o,share:i})=>({top:n,link:r,text:o,share:i}))}),ie=e=>typeof e=="object"&&e!==null&&!Array.isArray(e),_=e=>typeof e=="string"&&e!==""?e:null,re=e=>e===null||_(e)!==null,D=e=>typeof e=="number"&&Number.isSafeInteger(e)&&e>0,Ut=e=>ie(e)&&D(e.viewport)&&D(e.width);function Ie(e,t){if(t===void 0)return{partId:e};if(!e||!D(t))throw new RangeError("A tab needs a part and a positive safe category identifier.");return{partId:e,tabCategoryId:t}}function Gt(e,t){let n=e.partId;if(!re(n))return null;if(!Object.hasOwn(e,"tabCategoryId"))return t(n);let r=e.tabCategoryId;return n!==null&&D(r)?t(n,r):null}function Vt(e,t){if(!Array.isArray(e))return null;let n=e,r=[];for(let o of n){let i=t(o);if(i===null)return null;r.push(i)}return r}function zt(e){if(!ie(e))return null;let t=_(e.top),n=_(e.link),r=e.text,o=e.share;return t===null||n===null||typeof r!="string"||!(o===null||typeof o=="number"&&o>=0&&o<=1)?null:{top:t,link:n,text:r,share:o}}var Yt=(e,t)=>e.find(n=>n===t)??null;var Ae={show:e=>{let t=_(e.token);return t===null?null:Nt(t)},cancel:qt,open:e=>Gt(e,Wt),outline:e=>{let t=e.partId,n=e.label;return re(t)&&typeof n=="string"?$t(t,n):null},mode:e=>{let t=Yt(Bt,e.mode);return t===null?null:Kt(t)},phone:e=>{let t=e.view;if(t==="closed"||t==="drawer")return Me({view:t});let n=_(e.partId);return t==="part"&&n!==null?Me({view:t,partId:n}):null},figures:e=>{let t=e.open,n=Vt(e.entries,zt);return re(t)&&n!==null?jt(t,n):null}},Jt=(e,t)=>typeof t=="string"&&Object.hasOwn(e,t),Qt=e=>ie(e)&&e.channel===y?e:null;function Fe(e){let t=Qt(e),n=t?.type;return t!==null&&Jt(Ae,n)?Ae[n](t):null}var De=`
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
`;function Re(e){if(!e||!/^c[1-9][0-9]*$/.test(e))return;let t=Number(e.slice(1));return Number.isSafeInteger(t)?t:void 0}function Ce(e,t,n){return t??(e==="edit"?n:null)}function Be(e){return e.view==="closed"?{drawer:!1}:{drawer:!0,part:e.view==="part"?e.partId:null}}function Ne(e){return Math.max(3,Math.round(100*e))}function qe(e,t,n){let r=te(e,t),o=r?.closest('[role="tablist"]');if(!(!r||!o)){for(let i of Array.from(o.querySelectorAll(E))){let l=i===r;i.setAttribute("aria-selected",String(l));let m=te(e,i.getAttribute("aria-controls")??"");m!==null&&(m.hidden=!l)}n&&r.focus()}}var le=`.mm__tabs a${E}`;function R(e){let t=e?.querySelector(`${le}[aria-selected="true"]`);return Re(t?.getAttribute("data-mm-target")??null)}function L(e,t){t.getAttribute("aria-selected")!=="true"&&qe(e,t.id,!1)}function ae(e,t,n){let r=Array.from(t.querySelectorAll(le)).find(o=>o.getAttribute("data-mm-target")===`c${n}`);r&&L(e,r)}function We(e,t){let n=t.closest(le);return n?(L(e,n),!0):!1}var $e="data-mm-figure",Ke="--mm-figure-length",je="data-mm-key",B="data-mm-link",se=(e,t,n,r)=>Array.from(e.querySelectorAll(t)).find(o=>o.getAttribute(n)===r)??null,C=(e,t)=>t===null?null:se(e,ee,je,t);function Xt(e,{top:t,link:n}){let r=C(e,t),o=r&&se(r,`[${B}]`,B,n);return o&&n===t?r.querySelector(":scope > .mm__link"):o}function Zt(e){for(let t of e.querySelectorAll(`[${$e}]`))t.parentElement?.style.removeProperty(Ke),t.remove()}function Ue(e,t,n){let r=e.document,o=null,i=new CSSStyleSheet,l=()=>{r.adoptedStyleSheets=[...r.adoptedStyleSheets.filter(d=>d!==i),i]};function m(d){let p=t();if(!p?.contains(d))return;let u=d.closest(E);if(u){L(p,u);return}let c=d.closest("[data-mm-panel]")?null:d.closest(ee)?.getAttribute(je);c&&n(He(c))}function g(){let d={capture:!0};for(let p of["pointerover","pointerleave","focusin"])e.addEventListener(p,u=>u.stopImmediatePropagation(),d);e.addEventListener("keydown",p=>{p.key==="Escape"&&p.stopImmediatePropagation()},d),e.addEventListener("click",p=>{p.preventDefault(),p.stopImmediatePropagation(),p.target instanceof Element&&m(p.target)},d)}let f=d=>d?.querySelector(`${E}[aria-selected="true"]`)?.getAttribute(B)??null;return{take(d){o===null&&(i.replaceSync(De),l(),g()),o=d},draw(d){let p=o?.entries??[];Zt(d),d.toggleAttribute("data-mm-figures",p.length>0);for(let u of p){let c=Xt(d,u);if(!c)continue;let h=r.createElement("span");h.setAttribute($e,""),h.textContent=u.text,c.append(h),u.share!==null&&c.style.setProperty(Ke,`${Ne(u.share)}%`)}},open(d){d.dispatchEvent(new CustomEvent("mm:reveal",{detail:C(d,o?.open??null)}))},follow(d,p){let u=o?.open??null,c=f(C(d,u)),h=C(p,u),b=c===null||h===null?null:se(h,E,B,c);b&&L(p,b)},wear:l}}function Ge(e,t){let n=e.matchMedia(`(min-width: ${t}px)`);return{isBar:()=>n.matches,watch(r){let o=i=>r(i.matches);return n.addEventListener("change",o),()=>n.removeEventListener("change",o)}}}var me=Object.freeze({hoverDelay:150,barFrom:768,submenus:null}),Ye=e=>typeof e=="object"&&e!==null&&!Array.isArray(e),Ve=(e,t)=>typeof e=="number"&&Number.isFinite(e)&&e>=0?e:t,ze=e=>typeof e=="string"&&e!==""?e:null;function en(e){if(!Ye(e))return null;let t=ze(e.url),n=ze(e.key);return t===null||n===null?null:{url:t,key:n}}function tn(e){try{return JSON.parse(e??"")}catch{return null}}function Je(e){let t=tn(e);return Ye(t)?{hoverDelay:Ve(t.hoverDelay,me.hoverDelay),barFrom:Ve(t.barFrom,me.barFrom),submenus:en(t.submenus)}:me}function Qe(e,t){try{if(!t?.isConnected||t.hasAttribute("data-mm-drawer"))return;let{barFrom:n}=Je(t.querySelector("script[data-mm-config]")?.textContent),r=t.querySelector(":scope > .mm__bar");if(!r||!Ge(e,n).isBar())return;let o=e.getComputedStyle(r);if(o.display!=="flex"&&o.display!=="inline-flex"||o.flexDirection!=="row"&&o.flexDirection!=="row-reverse")return;let i=r.querySelectorAll(":scope > .mm__item:not([hidden])"),l={visibilityProperty:!0,opacityProperty:!0};if(!r.checkVisibility(l)||!Array.from(i).some(g=>g.checkVisibility(l)))return;let m=Math.floor(r.clientWidth-parseFloat(o.paddingLeft)-parseFloat(o.paddingRight));return m>0?{viewport:e.innerWidth,width:m}:void 0}catch{return}}function Xe(e,t,n){let r=new DOMParser().parseFromString(t,"text/html").body.firstElementChild;return r instanceof HTMLElement&&r.matches(n)&&!r.nextElementSibling?e.adoptNode(r):void 0}function nn(e,t){if(!t||typeof t!="object"||!("nav"in t)||typeof t.nav!="string"||!("styles"in t)||typeof t.styles!="string"||!("hidden"in t))return null;let n=A(t.hidden),r="bottom"in t?t.bottom:"";if(typeof r!="string")return null;if(t.nav===""&&t.styles===""&&r===""&&n?.length===0)return{nav:null,styles:null,hidden:[]};let o=Xe(e,t.nav,"nav[data-mm]"),i=r===""?null:Xe(e,r,Z);if(!n||!o?.querySelector(":scope > .mm__bar")||i===void 0)return null;let l=new CSSStyleSheet;return l.replaceSync(t.styles),{nav:o,bottom:i,styles:l,hidden:n,written:JSON.stringify([t.nav,r,t.styles])}}var de=e=>e.querySelector("nav[data-mm]"),rn={token:null,stillShown:()=>!1};function Ze(e,t,n,r,o=rn){let i=e.document;return V(e,{address:t,openedWith:o.token,stillShown:o.stillShown,parse:l=>nn(i,l),swap:r,drawn:(l,m)=>n(m==="shown"?P(l,m,Qe(e,de(i))):P(l,m))})}var ue="data-mm-editor",O="nav[data-mm]",on="[data-mm-part]",ln="data-mm-part",an="data-mm-hidden",et=".mm__item[data-mm-open]",sn="data-mm-open",rt="data-mm-ready",ot=e=>{let t=e?.getAttribute(ln)??"";return t===""?null:t};function ce(e){let n=Array.from(e.querySelectorAll(`${O} ${et}`)).find(o=>o.querySelector(et)===null),r=ot(n);return oe(r,r===null?void 0:R(n))}var pe=e=>A(I(e,an));function tt(e,t){e!==null&&t(Le(e))}function mn(e,t){e.addEventListener("click",n=>{let r=n.target instanceof Element?n.target:null,o=r?.closest(O);if(!r||!o||r.closest("[data-mm-try]")||We(o,r))return;let i=ot(r.closest(on));i!==null&&t(r.closest("[data-mm-add]")?Oe(i):Pe(i))})}function dn(e,t,n){let r=oe(null),o=()=>{let l=ce(e);(l.partId!==r.partId||l.tabCategoryId!==r.tabCategoryId)&&(r=l,t(l))},i=new MutationObserver(l=>{l.some(m=>m.attributeName==="aria-selected")&&n.tabChanged?.(),o()});return()=>{i.disconnect();for(let l of e.querySelectorAll(O))i.observe(l,{attributes:!0,attributeFilter:[sn,"aria-selected"],subtree:!0});o()}}var nt=e=>Array.from(e.querySelectorAll(O)).every(t=>t.hasAttribute(rt));function un(e,t){if(nt(e)){t();return}let n=new MutationObserver(()=>{nt(e)&&(n.disconnect(),t())});for(let r of e.querySelectorAll(O))n.observe(r,{attributes:!0,attributeFilter:[rt]})}var cn=(e,t)=>e[t.type](t);function pn(e,t){e.listen(n=>{let r=Fe(n);r!==null&&cn(t,r)})}function it(e,t,n,r=!1){let o=J(e,t,ue);if(o===null)return;let i=o.tell,m=typeof n=="function"?n({tell:i,replaced:f=>{g(),tt(f,i)}}):n,g=dn(e,i,m);pn(o,m),un(e,Q(o,{ready:_e,drawn:P},r?M(e):null)),tt(pe(e),i),mn(e,i),g(),j(e)}function mt(e){let t=G(e,{origin:ue,settings:"data-mm-preview"}),n=t?.own.addBlock;return t===null||typeof n!="string"?null:{fragmentAddress:t.fragmentAddress,expired:t.expired,addBlock:n}}var w={part:"data-mm-part",edit:"data-mm-edit",try:"data-mm-try",selected:"data-mm-selected",label:"data-mm-label"},lt="data-mm-frame";function dt(e,t){return t===null?[]:Array.from(e.querySelectorAll(`[${w.part}]`)).filter(n=>n.getAttribute(w.part)===t&&!n.closest('[role="tabpanel"][hidden]'))}var N=(e,t)=>dt(e,t)[0]??null;function k(e,t){e.dispatchEvent(new CustomEvent("mm:reveal",{detail:N(e,t)}))}var fn=e=>e.matches(".mm__item")?e.querySelector(":scope > .mm__link"):null;function gn(e,t){let n=dt(e,t);return n.filter(r=>!n.some(o=>o!==r&&o.contains(r))).map(r=>fn(r)??r)}function at(e,t,n){let r=e.ownerDocument.createElement("span");r.setAttribute(t,""),r.textContent=n,e.append(r)}var st={mark(e,t){if(e.setAttribute(w.selected,""),!e.hasAttribute(w.part)){at(e,lt,"");return}t!==""&&at(e,w.label,t)},clear(e){e.querySelectorAll(`[${w.selected}]`).forEach(t=>t.removeAttribute(w.selected)),e.querySelectorAll(`[${lt}], [${w.label}]`).forEach(t=>t.remove())}};function ut(e,t,n){let r=e.document,o=()=>de(r),i=()=>r.querySelector('p[data-mm-preview="off"]')!==null,l=Se(r,t.addBlock),m=Ue(e,o,n.tell),g=X(r),f=!1,d=Y(()=>f?null:o(),w,{marking:st,placesOf:gn}),p=()=>!f&&d.inEdit(),u=null,c=null,h=null,b,ge,ye=pe(r)??[];function q(a){if(!p()||b===void 0)return;let s=N(a,c);s&&(ae(a,s,b),b=void 0)}function ct(a){l.leaveOut(a),a.removeAttribute(w.edit),a.removeAttribute(w.try),st.clear(a),m.draw(a)}function W(a){if(f){ct(a);return}d.inEdit()?l.offer(a):l.leaveOut(a),d.dress(a)}function pt(){u&&(d.outline(null,""),d.outline(u.partId,u.label))}function he(a,s){let{drawer:T,part:v}=Be(s);a.dispatchEvent(new CustomEvent("mm:drawer",{detail:T})),v!==void 0&&(c!==v&&(b=void 0),c=v,k(a,v),pt())}r.addEventListener("mm:screen",a=>{let s=o();if(!(!s||f||!(a instanceof CustomEvent))){if(a.detail===!1&&h){he(s,h);return}a.detail===!0&&p()&&k(s,c)}});let we=o();we&&W(we);function ft(a,{nav:s,bottom:T,styles:v}){let H=ce(r),Te=H.partId===null?R(N(a,c)):H.tabCategoryId,Tt=K(a,w.part),bt=ve(r,T),be=(x,S)=>{if(r.dispatchEvent(new CustomEvent("mm:replace",{detail:{previous:x,nav:S}})),f){m.open(S);return}k(S,Ce(p()?"edit":"try",H.partId,c))};return g({previous:a,next:s,styles:v,prepare:()=>$(a,s),settle(){let x=N(s,H.partId??c);x&&Te!==void 0&&ae(s,x,Te),q(s),W(s),be(a,s),Tt(s),d.look(),s.querySelectorAll("[data-mm-open]").forEach(S=>S.setAttribute("data-mm-restored","")),f&&m.follow(a,s)},putBack(x){bt(),x&&be(s,a)}})}function gt(a){let s=o();return a.nav===null?s===null&&i():!s||s.getAttribute("data-mm")!==a.nav.getAttribute("data-mm")?!1:ge===a.written?!0:ft(s,a)?(ge=a.written,r.querySelector("style[data-mm-own]")?.remove(),f&&m.wear(),!0):!1}function yt(a){a.outcome==="shown"&&n.replaced(ye),n.tell(a)}let{show:ht,cancel:wt}=Ze(e,t.fragmentAddress,yt,a=>{let s=gt(a);return s&&(ye=a.hidden),s},{token:t.expired?null:M(r),stillShown:()=>o()!==null||i()});return{show:({token:a})=>ht(a),cancel:wt,open({partId:a,tabCategoryId:s}){c=a,b=s;let T=o();T&&p()&&(q(T),k(T,a))},tabChanged(){let a=o();a&&p()&&d.dress(a)},outline(a){u=a,d.outline(a.partId,a.label)},mode(a){let s=o(),T=a.mode==="edit";f||!s||T===d.inEdit()||(T?(l.offer(s),d.turn("edit"),q(s),k(s,c)):(k(s,null),l.leaveOut(s),d.turn("try")))},phone(a){h=a;let s=o();!f&&s&&he(s,a)},figures(a){f=!0,m.take(a);let s=o();s&&(W(s),m.open(s))}}}var fe=mt(document);fe&&it(document,window.parent,e=>ut(window,fe,e),fe.expired);})();
