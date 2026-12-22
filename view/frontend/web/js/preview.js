/*! Built from frontend/storefront by npm run build: edit the sources, not this file. */
"use strict";(()=>{var h="hryvinskyi:mega-menu-preview";var dt=["edit","try"],ce=()=>({channel:h,type:"ready"}),fe=e=>({channel:h,type:"partClicked",partId:e}),j=(e,t)=>({channel:h,type:"submenuShown",...he(e,t)}),pe=e=>({channel:h,type:"partsHidden",partIds:[...e]}),ge=e=>({channel:h,type:"addBlockAsked",columnId:e});function v(e,t,n){if(t==="shown"&&wt(n)){let{viewport:r,width:o}=n;return{channel:h,type:"drawn",token:e,outcome:t,barRoom:{viewport:r,width:o}}}return{channel:h,type:"drawn",token:e,outcome:t}}var ye=e=>({channel:h,type:"barItemPicked",key:e}),ct=e=>({channel:h,type:"show",token:e}),ft=()=>({channel:h,type:"cancel"}),pt=(e,t)=>({channel:h,type:"open",...he(e,t)}),gt=(e,t)=>({channel:h,type:"outline",partId:e,label:t}),yt=e=>({channel:h,type:"mode",mode:e}),ue=e=>e.view==="part"?{channel:h,type:"phone",view:"part",partId:e.partId}:{channel:h,type:"phone",view:e.view},ht=(e,t)=>({channel:h,type:"figures",open:e,entries:t.map(({top:n,link:r,text:o,share:i})=>({top:n,link:r,text:o,share:i}))}),V=e=>typeof e=="object"&&e!==null&&!Array.isArray(e),L=e=>typeof e=="string"&&e!==""?e:null,$=e=>e===null||L(e)!==null,C=e=>typeof e=="number"&&Number.isSafeInteger(e)&&e>0,wt=e=>V(e)&&C(e.viewport)&&C(e.width);function he(e,t){if(t===void 0)return{partId:e};if(!e||!C(t))throw new RangeError("A tab needs a part and a positive safe category identifier.");return{partId:e,tabCategoryId:t}}function Tt(e,t){let n=e.partId;if(!$(n))return null;if(!Object.hasOwn(e,"tabCategoryId"))return t(n);let r=e.tabCategoryId;return n!==null&&C(r)?t(n,r):null}function bt(e,t){if(!Array.isArray(e))return null;let n=e,r=[];for(let o of n){let i=t(o);if(i===null)return null;r.push(i)}return r}function vt(e){if(!V(e))return null;let t=L(e.top),n=L(e.link),r=e.text,o=e.share;return t===null||n===null||typeof r!="string"||!(o===null||typeof o=="number"&&o>=0&&o<=1)?null:{top:t,link:n,text:r,share:o}}var Et=(e,t)=>e.find(n=>n===t)??null;var de={show:e=>{let t=L(e.token);return t===null?null:ct(t)},cancel:ft,open:e=>Tt(e,pt),outline:e=>{let t=e.partId,n=e.label;return $(t)&&typeof n=="string"?gt(t,n):null},mode:e=>{let t=Et(dt,e.mode);return t===null?null:yt(t)},phone:e=>{let t=e.view;if(t==="closed"||t==="drawer")return ue({view:t});let n=L(e.partId);return t==="part"&&n!==null?ue({view:t,partId:n}):null},figures:e=>{let t=e.open,n=bt(e.entries,vt);return $(t)&&n!==null?ht(t,n):null}},xt=(e,t)=>typeof t=="string"&&Object.hasOwn(e,t),_t=e=>V(e)&&e.channel===h?e:null;function we(e){let t=_t(e),n=t?.type;return t!==null&&xt(de,n)?de[n](t):null}function Te(e,t){let n=e.matchMedia(`(min-width: ${t}px)`);return{isBar:()=>n.matches,watch(r){let o=i=>r(i.matches);return n.addEventListener("change",o),()=>n.removeEventListener("change",o)}}}var G=Object.freeze({hoverDelay:150,barFrom:768,submenus:null}),Ee=e=>typeof e=="object"&&e!==null&&!Array.isArray(e),be=(e,t)=>typeof e=="number"&&Number.isFinite(e)&&e>=0?e:t,ve=e=>typeof e=="string"&&e!==""?e:null;function kt(e){if(!Ee(e))return null;let t=ve(e.url),n=ve(e.key);return t===null||n===null?null:{url:t,key:n}}function St(e){try{return JSON.parse(e??"")}catch{return null}}function xe(e){let t=St(e);return Ee(t)?{hoverDelay:be(t.hoverDelay,G.hoverDelay),barFrom:be(t.barFrom,G.barFrom),submenus:kt(t.submenus)}:G}function R(e,t){try{if(!t?.isConnected||t.hasAttribute("data-mm-drawer"))return;let{barFrom:n}=xe(t.querySelector("script[data-mm-config]")?.textContent),r=t.querySelector(":scope > .mm__bar");if(!r||!Te(e,n).isBar())return;let o=e.getComputedStyle(r);if(o.display!=="flex"&&o.display!=="inline-flex"||o.flexDirection!=="row"&&o.flexDirection!=="row-reverse")return;let i=r.querySelectorAll(":scope > .mm__item:not([hidden])"),l={visibilityProperty:!0,opacityProperty:!0};if(!r.checkVisibility(l)||!Array.from(i).some(u=>u.checkVisibility(l)))return;let c=Math.floor(r.clientWidth-parseFloat(o.paddingLeft)-parseFloat(o.paddingRight));return c>0?{viewport:e.innerWidth,width:c}:void 0}catch{return}}var z="nav[data-mm-bottom]";function _e(e,t){let n=e.querySelector(z),r=n?.parentElement??e.body,o=n?.nextSibling??null;return n?.remove(),t&&r.insertBefore(t,o),()=>{t?.remove(),n&&r.insertBefore(n,o)}}var Se=(e,t)=>{let n=new Map;for(let r of e){let o=t(r);n.set(o,[...n.get(o)??[],r])}return n};function At(e,t){let n=e.ownerDocument.createComment("");e.replaceWith(n),t.replaceWith(e),n.replaceWith(t)}function Ae(e,t){let n=o=>o.outerHTML,r=Se(e.querySelectorAll("img"),n);for(let o of t.querySelectorAll("img")){let i=r.get(n(o))?.shift();i&&At(i,o)}}var ke=e=>`${e.closest("[data-mm-part]")?.getAttribute("data-mm-part")??""} ${e.classList[0]??""}`;function Pe(e){let t=[e,...e.querySelectorAll("*")].filter(({scrollTop:n,scrollLeft:r})=>n!==0||r!==0).map(n=>({place:ke(n),top:n.scrollTop,left:n.scrollLeft}));return n=>{if(t.length===0)return;let r=Se([n,...n.querySelectorAll("*")],ke);for(let{place:o,top:i,left:l}of t){let c=r.get(o)?.[0];c&&(c.scrollTop=i,c.scrollLeft=l)}}}var Pt=".mm__toggle",Me=`${Pt},.mm__link--toggle`,Y=".mm__bar > .mm__item";var E='[role="tab"]';function J(e,t){let n=e.ownerDocument.getElementById(t);return n!==null&&e.contains(n)?n:null}var Mt=".mm__col[data-mm-part]",Lt=".mm__block--nothing",Ot="[data-mm-add]",Q="mm__link--toggle",Le=e=>Array.from(e.querySelectorAll(Mt)).filter(t=>t.childElementCount===0);function F(e){let t=e.ownerDocument.createComment("");return e.replaceWith(t),()=>t.replaceWith(e)}function Ht(e){let t=["aria-expanded","aria-controls"].map(n=>[n,e.getAttribute(n)]);return t.forEach(([n])=>e.removeAttribute(n)),e.classList.remove(Q),()=>{t.forEach(([n,r])=>r!==null&&e.setAttribute(n,r)),e.classList.add(Q)}}function It(e){let t=Array.from(e.parentElement?.children??[]).find(n=>n.matches(Me));return[...t?[t.classList.contains(Q)?Ht(t):F(t)]:[],F(e)]}function Ct(e){let t=Array.from(e.querySelectorAll(Lt),F);for(let n of Le(e)){let r=n.closest("[data-mm-panel]"),o=n.parentElement;t.unshift(F(n)),r&&o?.parentElement===r&&o.childElementCount===0&&t.unshift(...It(r).reverse())}return()=>t.forEach(n=>n())}function Oe(e,t){let n=new WeakMap,r=e.querySelector('template[data-mm-glyph="add"]');return{offer(o){n.get(o)?.(),n.delete(o);for(let i of Le(o)){let l=e.createElement("button");l.type="button",l.setAttribute("data-mm-add",""),r&&l.append(r.content.cloneNode(!0)),l.append(t),i.append(l)}},leaveOut(o){n.has(o)||(o.querySelectorAll(Ot).forEach(i=>i.remove()),n.set(o,Ct(o)))}}}var He=`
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
`;function Ie(e,t,n,r){return r&&t===n?we(e):null}function Ce(e){if(!e||!/^c[1-9][0-9]*$/.test(e))return;let t=Number(e.slice(1));return Number.isSafeInteger(t)?t:void 0}function Re(e,t,n){return t??(e==="edit"?n:null)}function Fe(e){return e.view==="closed"?{drawer:!1}:{drawer:!0,part:e.view==="part"?e.partId:null}}function Be(e){return Math.max(3,Math.round(100*e))}function De(){let e=0;return()=>{let t=++e;return()=>t===e}}function B(e){if(!Array.isArray(e))return null;let t=e;return t.every(n=>typeof n=="string"&&n!=="")?t:null}function qe(e,t,n){let r=J(e,t),o=r?.closest('[role="tablist"]');if(!(!r||!o)){for(let i of Array.from(o.querySelectorAll(E))){let l=i===r;i.setAttribute("aria-selected",String(l));let c=J(e,i.getAttribute("aria-controls")??"");c!==null&&(c.hidden=!l)}n&&r.focus()}}var X=`.mm__tabs a${E}`;function D(e){let t=e?.querySelector(`${X}[aria-selected="true"]`);return Ce(t?.getAttribute("data-mm-target")??null)}function O(e,t){t.getAttribute("aria-selected")!=="true"&&qe(e,t.id,!1)}function Z(e,t,n){let r=Array.from(t.querySelectorAll(X)).find(o=>o.getAttribute("data-mm-target")===`c${n}`);r&&O(e,r)}function Ne(e,t){let n=t.closest(X);return n?(O(e,n),!0):!1}var We="data-mm-figure",Ke="--mm-figure-length",Ue="data-mm-key",N="data-mm-link",ee=(e,t,n,r)=>Array.from(e.querySelectorAll(t)).find(o=>o.getAttribute(n)===r)??null,q=(e,t)=>t===null?null:ee(e,Y,Ue,t);function Rt(e,{top:t,link:n}){let r=q(e,t),o=r&&ee(r,`[${N}]`,N,n);return o&&n===t?r.querySelector(":scope > .mm__link"):o}function Ft(e){for(let t of e.querySelectorAll(`[${We}]`))t.parentElement?.style.removeProperty(Ke),t.remove()}function $e(e,t,n){let r=e.document,o=null,i=new CSSStyleSheet,l=()=>{r.adoptedStyleSheets=[...r.adoptedStyleSheets.filter(m=>m!==i),i]};function c(m){let d=t();if(!d?.contains(m))return;let g=m.closest(E);if(g){O(d,g);return}let p=m.closest("[data-mm-panel]")?null:m.closest(Y)?.getAttribute(Ue);p&&n(ye(p))}function u(){let m={capture:!0};for(let d of["pointerover","pointerleave","focusin"])e.addEventListener(d,g=>g.stopImmediatePropagation(),m);e.addEventListener("keydown",d=>{d.key==="Escape"&&d.stopImmediatePropagation()},m),e.addEventListener("click",d=>{d.preventDefault(),d.stopImmediatePropagation(),d.target instanceof Element&&c(d.target)},m)}let y=m=>m?.querySelector(`${E}[aria-selected="true"]`)?.getAttribute(N)??null;return{take(m){o===null&&(i.replaceSync(He),l(),u()),o=m},draw(m){let d=o?.entries??[];Ft(m),m.toggleAttribute("data-mm-figures",d.length>0);for(let g of d){let p=Rt(m,g);if(!p)continue;let w=r.createElement("span");w.setAttribute(We,""),w.textContent=g.text,p.append(w),g.share!==null&&p.style.setProperty(Ke,`${Be(g.share)}%`)}},open(m){m.dispatchEvent(new CustomEvent("mm:reveal",{detail:q(m,o?.open??null)}))},follow(m,d){let g=o?.open??null,p=y(q(m,g)),w=q(d,g),x=p===null||w===null?null:ee(w,E,N,p);x&&O(d,x),l()}}}function je(e,t,n){let r=new DOMParser().parseFromString(t,"text/html").body.firstElementChild;return r instanceof HTMLElement&&r.matches(n)&&!r.nextElementSibling?e.adoptNode(r):void 0}function Bt(e,t){if(!t||typeof t!="object"||!("nav"in t)||typeof t.nav!="string"||!("styles"in t)||typeof t.styles!="string"||!("hidden"in t))return null;let n=B(t.hidden),r="bottom"in t?t.bottom:"";if(typeof r!="string")return null;if(t.nav===""&&t.styles===""&&r===""&&n?.length===0)return{nav:null,styles:null,hidden:[]};let o=je(e,t.nav,"nav[data-mm]"),i=r===""?null:je(e,r,z);if(!n||!o?.querySelector(":scope > .mm__bar")||i===void 0)return null;let l=new CSSStyleSheet;return l.replaceSync(t.styles),{nav:o,bottom:i,styles:l,hidden:n,written:JSON.stringify([t.nav,r,t.styles])}}var te=e=>e.querySelector("nav[data-mm]");function Dt(e,t){if(e.document.visibilityState==="hidden"){t();return}e.requestAnimationFrame(t)}function Ve(e,t,n,r){let o=De(),i,l=()=>i?.abort();e.addEventListener("pagehide",l);function c(u){l();let y=new AbortController;i=y;let m=o(),d=AbortSignal.timeout(1e4),g=AbortSignal.any([y.signal,d]),p=()=>m()&&!y.signal.aborted,w=()=>{p()&&(y.abort(),n(v(u,"refused")))};d.addEventListener("abort",w,{once:!0,signal:y.signal});async function x(){let _=t&&new URL(t,e.location.href);if(!_||_.origin!==e.location.origin){w();return}_.searchParams.set("draft",u);let k=await e.fetch(_.href,{mode:"same-origin",redirect:"error",cache:"no-store",signal:g,headers:{Accept:"application/json"}});if(!p())return;if(!k.ok){y.abort(),n(v(u,k.status===410?"expired":"refused"));return}let S=await k.json();if(!p())return;let A=Bt(e.document,S);if(!A){w();return}d.removeEventListener("abort",w),Dt(e,()=>{if(!p())return;let M;try{M=r(A)}catch{w();return}n(M?v(u,"shown",R(e,te(e.document))):v(u,"refused"))})}x().catch(w)}return{show:c,cancel:l}}function qt(e){let{scrollingElement:t,defaultView:n}=e.ownerDocument;for(let r=e.parentElement;r!==null&&r!==t;r=r.parentElement)if(r.scrollHeight>r.clientHeight&&/auto|scroll/.test(n?.getComputedStyle(r).overflowY??""))return r;return t}function Ge(e){let t=qt(e);if(t===null||e.getClientRects().length===0)return!1;let n=t===e.ownerDocument.scrollingElement?0:t.getBoundingClientRect().top,{top:r,bottom:o}=e.getBoundingClientRect(),i=r-40-n,l=o+40-n-t.clientHeight;return i<0?t.scrollTop=l+t.scrollTop<=0?0:t.scrollTop+i:l>0&&(t.scrollTop+=Math.min(i,l)),!0}var ze="data-mm-editor",H="nav[data-mm]",Nt="[data-mm-part]",Wt="data-mm-part",Kt="a[href]",Ut='script[type="application/json"][data-mm-hidden]',Ye=".mm__item[data-mm-open]",$t="data-mm-open",Xe="data-mm-ready",Ze=e=>{let t=e?.getAttribute(Wt)??"";return t===""?null:t};function ne(e){let n=Array.from(e.querySelectorAll(`${H} ${Ye}`)).find(o=>o.querySelector(Ye)===null),r=Ze(n);return j(r,r===null?void 0:D(n))}function re(e){let t=e.querySelector(Ut)?.textContent??null;if(t===null)return null;try{let n=JSON.parse(t);return B(n)}catch{return null}}function Je(e,t){e!==null&&t(pe(e))}function jt(e,t){e.addEventListener("click",n=>{let r=n.target instanceof Element?n.target:null,o=r?.closest(H);if(!r||!o||r.closest("[data-mm-try]")||Ne(o,r))return;let i=Ze(r.closest(Nt));i!==null&&t(r.closest("[data-mm-add]")?ge(i):fe(i))})}function Vt(e){e.addEventListener("click",t=>{t.target instanceof Element&&t.target.closest(Kt)!==null&&t.preventDefault()}),e.addEventListener("submit",t=>{t.preventDefault()});for(let t of e.querySelectorAll("header form"))t.submit=()=>{}}function Gt(e,t,n){let r=j(null),o=()=>{let l=ne(e);(l.partId!==r.partId||l.tabCategoryId!==r.tabCategoryId)&&(r=l,t(l))},i=new MutationObserver(l=>{l.some(c=>c.attributeName==="aria-selected")&&n.tabChanged?.(),o()});return()=>{i.disconnect();for(let l of e.querySelectorAll(H))i.observe(l,{attributes:!0,attributeFilter:[$t,"aria-selected"],subtree:!0});o()}}var Qe=e=>Array.from(e.querySelectorAll(H)).every(t=>t.hasAttribute(Xe));function zt(e,t){if(Qe(e)){t();return}let n=new MutationObserver(()=>{Qe(e)&&(n.disconnect(),t())});for(let r of e.querySelectorAll(H))n.observe(r,{attributes:!0,attributeFilter:[Xe]})}var Yt=(e,t)=>e[t.type](t);function Jt(e,t,n,r){e.addEventListener("message",o=>{let i=Ie(o.data,o.origin,t,o.source===n);i!==null&&Yt(r,i)})}function et(e,t,n,r=!1){let o=e.querySelector(`script[${ze}]`)?.getAttribute(ze)??"",i=e.defaultView;if(o===""||o==="*"||i===null)return;let l=m=>t.postMessage(m,o),u=typeof n=="function"?n({tell:l,replaced:m=>{y(),Je(m,l)}}):n,y=Gt(e,l,u);Jt(i,o,t,u),zt(e,()=>{l(ce());let m=new URL(e.URL).searchParams.get("draft");r&&m&&l(v(m,"expired"))}),Je(re(e),l),jt(e,l),y(),Vt(e)}function ot(e){let t=e.querySelector('script[type="application/json"][data-mm-preview]')?.textContent;if(!t)return null;try{let n=JSON.parse(t);return!n||typeof n!="object"||!("editorOrigin"in n)||typeof n.editorOrigin!="string"||n.editorOrigin!==e.querySelector("script[data-mm-editor]")?.getAttribute("data-mm-editor")||!("fragmentAddress"in n)||!(n.fragmentAddress===null||typeof n.fragmentAddress=="string")||!("expired"in n)||typeof n.expired!="boolean"||!("addBlock"in n)||typeof n.addBlock!="string"?null:{fragmentAddress:n.fragmentAddress,expired:n.expired,addBlock:n.addBlock}}catch{return null}}function it(e,t){return t===null?[]:Array.from(e.querySelectorAll("[data-mm-part]")).filter(n=>n.getAttribute("data-mm-part")===t&&!n.closest('[role="tabpanel"][hidden]'))}var W=(e,t)=>it(e,t)[0]??null;function P(e,t){e.dispatchEvent(new CustomEvent("mm:reveal",{detail:W(e,t)}))}var tt="data-mm-frame",nt="data-mm-label";function rt(e,t,n){let r=e.ownerDocument.createElement("span");r.setAttribute(t,""),r.textContent=n,e.append(r)}var Qt=e=>e.filter(t=>!e.some(n=>n!==t&&n.contains(t)));function oe(e,t){e.querySelectorAll("[data-mm-selected]").forEach(n=>n.removeAttribute("data-mm-selected")),e.querySelectorAll(`[${tt}], [${nt}]`).forEach(n=>n.remove());for(let n of Qt(it(e,t?.partId??null))){let r=n.matches(".mm__item")?n.querySelector(":scope > .mm__link"):null;(r??n).setAttribute("data-mm-selected",""),r?rt(r,tt,""):t?.label&&rt(n,nt,t.label)}}function lt(e,t,n){let r=e.document,o=()=>te(r),i=()=>r.querySelector('p[data-mm-preview="off"]')!==null,l=Oe(r,t.addBlock),c=$e(e,o,n.tell),u="edit",y=null,m=!1,d=null,g=null,p,w,x=t.expired?null:new URL(r.URL).searchParams.get("draft"),_;function k(a){if(u!=="edit"||p===void 0)return;let s=W(a,d);s&&(Z(a,s,p),p=void 0)}function S(a){a.toggleAttribute("data-mm-try",u==="try"),a.toggleAttribute("data-mm-edit",u==="edit"),u==="edit"?l.offer(a):l.leaveOut(a),oe(a,u==="edit"?y:null),u==="figures"&&c.draw(a)}function A(a){let s=m&&u==="edit"?a.querySelector("[data-mm-selected]"):null;s&&Ge(s)&&(m=!1)}function M(a,s){let{drawer:T,part:f}=Fe(s);a.dispatchEvent(new CustomEvent("mm:drawer",{detail:T})),f!==void 0&&(d!==f&&(p=void 0),d=f,P(a,f),m=!0,A(a))}r.addEventListener("mm:screen",a=>{let s=o();!s||u==="figures"||!(a instanceof CustomEvent)||(a.detail===!1&&g?M(s,g):a.detail===!0&&u==="edit"&&P(s,d))});let le=o();le&&S(le);let{show:at,cancel:ae}=Ve(e,t.fragmentAddress,n.tell,a=>{let s=o(),{hidden:T}=a;if(a.nav===null)return s||!i()?!1:(n.replaced(T),!0);let{nav:f,bottom:st,styles:K}=a;if(!s||s.getAttribute("data-mm")!==f.getAttribute("data-mm"))return!1;if(_===a.written)return n.replaced(T),!0;let I=ne(r),se=b=>{if(u==="figures"){c.open(b);return}P(b,Re(u,I.partId,d))},me=I.partId===null?D(W(s,d)):I.tabCategoryId,U=[...r.adoptedStyleSheets],mt=Pe(s);r.adoptedStyleSheets=[...U,K];let ut=_e(r,st);try{if(Ae(s,f),s.replaceWith(f),me!==void 0){let b=W(f,I.partId??d);b&&Z(f,b,me)}k(f),S(f),r.dispatchEvent(new CustomEvent("mm:replace",{detail:{previous:s,nav:f}})),se(f),mt(f),A(f),f.querySelectorAll("[data-mm-open]").forEach(b=>b.setAttribute("data-mm-restored","")),r.adoptedStyleSheets=[...U.filter(b=>b!==w),K],r.querySelector("style[data-mm-own]")?.remove(),u==="figures"&&c.follow(s,f)}catch{return r.adoptedStyleSheets=U,ut(),f.isConnected&&(f.replaceWith(s),r.dispatchEvent(new CustomEvent("mm:replace",{detail:{previous:f,nav:s}})),se(s)),!1}return w=K,_=a.written,x=null,n.replaced(T),!0});return{show({token:a}){if(a!==x||o()===null&&!i()){at(a);return}ae(),n.replaced(re(r)??[]),n.tell(v(a,"shown",R(e,o())))},cancel:ae,open({partId:a,tabCategoryId:s}){d=a,p=s;let T=o();T&&u==="edit"&&(k(T),P(T,a))},tabChanged(){let a=o();a&&y&&u==="edit"&&oe(a,y)},outline(a){m=a.partId!==y?.partId||m,y=a;let s=o();s&&u==="edit"&&(oe(s,a),A(s))},mode(a){let s=o();u==="figures"||u===a.mode||!s||(u=a.mode,u==="edit"?(S(s),k(s),P(s,d)):(P(s,null),S(s)))},phone(a){g=a;let s=o();u!=="figures"&&s&&M(s,a)},figures(a){u="figures",c.take(a);let s=o();s&&(S(s),c.open(s))}}}var ie=ot(document);ie&&et(document,window.parent,e=>lt(window,ie,e),ie.expired);})();
