import{c as d}from"./createLucideIcon-uiVo5gSQ.js";import{c as l}from"./cn-DV3KWIbD.js";import{d as v,c as g,a,o as t,b as r,j as o,t as s,q as c,u as n,g as m,h as k,s as b}from"./app-DeA_uOAD.js";/**
 * @license lucide-vue-next v0.468.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const R=d("ActivityIcon",[["path",{d:"M22 12h-2.48a2 2 0 0 0-1.93 1.46l-2.35 8.36a.25.25 0 0 1-.48 0L9.24 2.18a.25.25 0 0 0-.48 0l-2.35 8.36A2 2 0 0 1 4.49 12H2",key:"169zse"}]]);/**
 * @license lucide-vue-next v0.468.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const f=d("ArrowDownRightIcon",[["path",{d:"m7 7 10 10",key:"1fmybs"}],["path",{d:"M17 7v10H7",key:"6fjiku"}]]);/**
 * @license lucide-vue-next v0.468.0 - ISC
 *
 * This source code is licensed under the ISC license.
 * See the LICENSE file in the root directory of this source tree.
 */const x=d("ArrowUpRightIcon",[["path",{d:"M7 7h10v10",key:"1tivn9"}],["path",{d:"M7 17 17 7",key:"1vkiza"}]]),y={class:"group relative overflow-hidden rounded-xl border border-border bg-card p-5 shadow-sm transition hover:border-brand-200 hover:shadow-md dark:hover:border-brand-900"},w={class:"flex items-start justify-between gap-4"},_={class:"min-w-0"},A={class:"text-sm font-medium text-muted-foreground"},z={class:"mt-2 text-2xl font-semibold tracking-tight text-foreground"},C={key:0,class:"mt-2 flex items-center gap-1.5 text-xs"},M={key:1,class:"text-muted-foreground"},j=v({__name:"StatCard",props:{label:{},value:{},icon:{},hint:{},trend:{},tone:{default:"brand"}},setup(h){const p=h,u={brand:"bg-brand-50 text-brand-600 dark:bg-brand-950/50 dark:text-brand-400",violet:"bg-violet-50 text-violet-600 dark:bg-violet-950/50 dark:text-violet-400",emerald:"bg-emerald-50 text-emerald-600 dark:bg-emerald-950/50 dark:text-emerald-400",amber:"bg-amber-50 text-amber-600 dark:bg-amber-950/50 dark:text-amber-400"},i=g(()=>(p.trend??0)>=0);return(e,B)=>(t(),a("div",y,[r("div",w,[r("div",_,[r("p",A,s(e.label),1),r("p",z,s(e.value),1),e.trend!==void 0||e.hint?(t(),a("div",C,[e.trend!==void 0?(t(),a("span",{key:0,class:c(n(l)("inline-flex items-center gap-0.5 font-medium",i.value?"text-emerald-600":"text-red-600"))},[(t(),m(b(i.value?n(x):n(f)),{class:"size-3"})),k(" "+s(Math.abs(e.trend))+"% ",1)],2)):o("",!0),e.hint?(t(),a("span",M,s(e.hint),1)):o("",!0)])):o("",!0)]),e.icon?(t(),a("span",{key:0,class:c(n(l)("grid size-10 shrink-0 place-items-center rounded-xl",u[e.tone]))},[(t(),m(b(e.icon),{class:"size-5"}))],2)):o("",!0)])]))}});export{R as A,j as _};
