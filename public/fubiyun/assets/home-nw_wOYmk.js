import{$ as e,B as t,C as n,D as r,E as i,H as a,P as o,Q as s,R as c,St as l,U as u,W as d,Z as f,_ as p,b as m,ct as h,d as g,g as _,h as v,ht as y,j as b,k as x,s as S,ut as C,v as w,vt as T,w as E,yt as D}from"./vue.runtime.esm-bundler-DH8qM8sw.js?v=20261217v2";import{Bn as O,Cn as k,Ct as ee,Dn as te,Hn as A,In as ne,Mn as re,Nt as ie,Sn as ae,St as oe,Xn as j,Yn as se,_r as ce,an as le,cr as M,dr as ue,fr as N,g as de,hr as P,kn as fe,lr as F,mr as I,nn as L,o as pe,pr as R,ut as me,vn as z,vr as B,yn as V,yr as H,zn as U}from"./router-Wt2KiKiJ.js?v=20261217v2";import{t as he}from"./get-slot-CYv6j0er.js?v=20261217v2";import{t as ge}from"./Ellipsis-G_8nHgt0.js?v=20261217v2";import{t as _e}from"./Space-InqvbOW0.js?v=20261217v2";import{i as ve,p as ye}from"./index.js?v=20261217v2";import{N as be,S as xe,_ as Se,h as Ce,y as we}from"./zjmf-admin-CmHM9d3c.js?v=20261217v2";var Te={xs:0,s:640,m:1024,l:1280,xl:1536,"2xl":1920};function Ee(e){return`(min-width: ${e}px)`}var W={};function G(e=Te){if(!se||typeof window.matchMedia!=`function`)return _(()=>[]);let t=C({}),n=Object.keys(e),r=(e,n)=>{e.matches?t.value[n]=!0:t.value[n]=!1};return n.forEach(t=>{let n=e[t],i,a;W[n]===void 0?(i=window.matchMedia(Ee(n)),i.addEventListener?i.addEventListener(`change`,e=>{a.forEach(n=>{n(e,t)})}):i.addListener&&i.addListener(e=>{a.forEach(n=>{n(e,t)})}),a=new Set,W[n]={mql:i,cbs:a}):(i=W[n].mql,a=W[n].cbs),a.add(r),i.matches&&a.forEach(e=>{e(i,t)})}),c(()=>{n.forEach(t=>{let{cbs:n}=W[e[t]];n.has(r)&&n.delete(r)})}),_(()=>{let{value:e}=t;return n.filter(t=>e[t])})}function De(e){let t=e.dirs?.find(({dir:e})=>e===S);return!!(t&&t.value===!1)}var Oe=O&&`loading`in document.createElement(`img`);function ke(e={}){let{root:t=null}=e;return{hash:`${e.rootMargin||`0px 0px 0px 0px`}-${Array.isArray(e.threshold)?e.threshold.join(`,`):e.threshold??`0`}`,options:Object.assign(Object.assign({},e),{root:(typeof t==`string`?document.querySelector(t):t)||document.documentElement})}}var K=new WeakMap,q=new WeakMap,J=new WeakMap,Ae=(e,t,n)=>{if(!e)return()=>{};let r=ke(t),{root:i}=r.options,a,o=K.get(i);o?a=o:(a=new Map,K.set(i,a));let s,c;a.has(r.hash)?(c=a.get(r.hash),c[1].has(e)||(s=c[0],c[1].add(e),s.observe(e))):(s=new IntersectionObserver(e=>{e.forEach(e=>{if(e.isIntersecting){let t=q.get(e.target),n=J.get(e.target);t&&t(),n&&(n.value=!0)}})},r.options),s.observe(e),c=[s,new Set([e])],a.set(r.hash,c));let l=!1,u=()=>{l||(q.delete(e),J.delete(e),l=!0,c[1].has(e)&&(c[0].unobserve(e),c[1].delete(e)),c[1].size<=0&&a.delete(r.hash),a.size||K.delete(i))};return q.set(e,u),J.set(e,n),u},je=A(`n-avatar-group`),Me=R(`avatar`,`
 width: var(--n-merged-size);
 height: var(--n-merged-size);
 color: #FFF;
 font-size: var(--n-font-size);
 display: inline-flex;
 position: relative;
 overflow: hidden;
 text-align: center;
 border: var(--n-border);
 border-radius: var(--n-border-radius);
 --n-merged-color: var(--n-color);
 background-color: var(--n-merged-color);
 transition:
 border-color .3s var(--n-bezier),
 background-color .3s var(--n-bezier),
 color .3s var(--n-bezier);
`,[B(N(`&`,`--n-merged-color: var(--n-color-modal);`)),H(N(`&`,`--n-merged-color: var(--n-color-popover);`)),N(`img`,`
 width: 100%;
 height: 100%;
 `),I(`text`,`
 white-space: nowrap;
 display: inline-block;
 position: absolute;
 left: 50%;
 top: 50%;
 `),R(`icon`,`
 vertical-align: bottom;
 font-size: calc(var(--n-merged-size) - 6px);
 `),I(`text`,`line-height: 1.25`)]),Ne=i({name:`Avatar`,props:Object.assign(Object.assign({},L.props),{size:[String,Number],src:String,circle:{type:Boolean,default:void 0},objectFit:String,round:{type:Boolean,default:void 0},bordered:{type:Boolean,default:void 0},onError:Function,fallbackSrc:String,intersectionObserverOptions:Object,lazy:Boolean,onLoad:Function,renderPlaceholder:Function,renderFallback:Function,imgProps:Object,color:String}),slots:Object,setup(e){let{mergedClsPrefixRef:n,inlineThemeDisabled:r}=V(e),i=C(!1),a=null,o=C(null),l=C(null),u=()=>{let{value:e}=o;if(e&&(a===null||a!==e.innerHTML)){a=e.innerHTML;let{value:t}=l;if(t){let{offsetWidth:n,offsetHeight:r}=t,{offsetWidth:i,offsetHeight:a}=e,o=.9,s=Math.min(n/i*o,r/a*o,1);e.style.transform=`translateX(-50%) translateY(-50%) scale(${s})`}}},d=b(je,null),p=_(()=>{let{size:t}=e;if(t)return t;let{size:n}=d||{};return n||`medium`}),m=L(`Avatar`,`-avatar`,Me,ye,e,n),h=b(ee,null),g=_(()=>{if(d)return!0;let{round:t,circle:n}=e;return t!==void 0||n!==void 0?t||n:h?h.roundRef.value:!1}),v=_(()=>d?!0:e.bordered||!1),y=_(()=>{let t=p.value,n=g.value,r=v.value,{color:i}=e,{self:{borderRadius:a,fontSize:o,color:s,border:c,colorModal:l,colorPopover:u},common:{cubicBezierEaseInOut:d}}=m.value,f;return f=typeof t==`number`?`${t}px`:m.value.self[ce(`height`,t)],{"--n-font-size":o,"--n-border":r?c:`none`,"--n-border-radius":n?`50%`:a,"--n-color":i||s,"--n-color-modal":i||l,"--n-color-popover":i||u,"--n-bezier":d,"--n-merged-size":`var(--n-avatar-size-override, ${f})`}}),x=r?z(`avatar`,_(()=>{let t=p.value,n=g.value,r=v.value,{color:i}=e,a=``;return t&&(typeof t==`number`?a+=`a${t}`:a+=t[0]),n&&(a+=`b`),r&&(a+=`c`),i&&(a+=ne(i)),a}),y,e):void 0,S=C(!e.lazy);t(()=>{if(e.lazy&&e.intersectionObserverOptions){let t,n=s(()=>{t?.(),t=void 0,e.lazy&&(t=Ae(l.value,e.intersectionObserverOptions,S))});c(()=>{n(),t?.()})}}),f(()=>e.src||e.imgProps?.src,()=>{i.value=!1});let w=C(!e.lazy);return{textRef:o,selfRef:l,mergedRoundRef:g,mergedClsPrefix:n,fitTextTransform:u,cssVars:r?void 0:y,themeClass:x?.themeClass,onRender:x?.onRender,hasLoadError:i,shouldStartLoading:S,loaded:w,mergedOnError:t=>{if(!S.value)return;i.value=!0;let{onError:n,imgProps:{onError:r}={}}=e;n?.(t),r?.(t)},mergedOnLoad:t=>{let{onLoad:n,imgProps:{onLoad:r}={}}=e;n?.(t),r?.(t),w.value=!0}}},render(){var e;let{$slots:t,src:n,mergedClsPrefix:r,lazy:i,onRender:a,loaded:o,hasLoadError:s,imgProps:c={}}=this;a?.();let l,u=!o&&!s&&(this.renderPlaceholder?this.renderPlaceholder():(e=this.$slots).placeholder?.call(e));return l=this.hasLoadError?this.renderFallback?this.renderFallback():ae(t.fallback,()=>[x(`img`,{src:this.fallbackSrc,style:{objectFit:this.objectFit}})]):k(t.default,e=>{if(e)return x(U,{onResize:this.fitTextTransform},{default:()=>x(`span`,{ref:`textRef`,class:`${r}-avatar__text`},e)});if(n||c.src){let e=this.src||c.src;return x(`img`,Object.assign(Object.assign({},c),{loading:Oe&&!this.intersectionObserverOptions&&i?`lazy`:`eager`,src:i&&this.intersectionObserverOptions?this.shouldStartLoading?e:void 0:e,"data-image-src":e,onLoad:this.mergedOnLoad,onError:this.mergedOnError,style:[c.style||``,{objectFit:this.objectFit},u?{height:`0`,width:`0`,visibility:`hidden`,position:`absolute`}:``]}))}}),x(`span`,{ref:`selfRef`,class:[`${r}-avatar`,this.themeClass],style:this.cssVars},l,i&&u)}}),Y=A(`n-grid`),X={span:{type:[Number,String],default:1},offset:{type:[Number,String],default:0},suffix:Boolean,privateOffset:Number,privateSpan:Number,privateColStart:Number,privateShow:{type:Boolean,default:!0}};te(X);var Pe=i({__GRID_ITEM__:!0,name:`GridItem`,alias:[`Gi`],props:X,setup(){let{isSsrRef:e,xGapRef:t,itemStyleRef:n,overflowRef:i,layoutShiftDisabledRef:a}=b(Y),o=r();return{overflow:i,itemStyle:n,layoutShiftDisabled:a,mergedXGap:_(()=>M(t.value||0)),deriveStyle:()=>{e.value;let{privateSpan:n=1,privateShow:r=!0,privateColStart:i=void 0,privateOffset:a=0}=o.vnode.props,{value:s}=t,c=M(s||0);return{display:r?``:`none`,gridColumn:`${i??`span ${n}`} / span ${n}`,marginLeft:a?`calc((100% - (${n} - 1) * ${c}) / ${n} * ${a} + ${c} * ${a})`:``}}}},render(){var e;if(this.layoutShiftDisabled){let{span:e,offset:t,mergedXGap:n}=this;return x(`div`,{style:{gridColumn:`span ${e} / span ${e}`,marginLeft:t?`calc((100% - (${e} - 1) * ${n}) / ${e} * ${t} + ${n} * ${t})`:``}},this.$slots)}return x(`div`,{style:[this.itemStyle,this.deriveStyle()]},(e=this.$slots).default?.call(e,{overflow:this.overflow}))}}),Fe={xs:0,s:640,m:1024,l:1280,xl:1536,xxl:1920},Z=24,Q=`__ssr__`,Ie=i({name:`Grid`,inheritAttrs:!1,props:{layoutShiftDisabled:Boolean,responsive:{type:[String,Boolean],default:`self`},cols:{type:[Number,String],default:Z},itemResponsive:Boolean,collapsed:Boolean,collapsedRows:{type:Number,default:1},itemStyle:[Object,String],xGap:{type:[Number,String],default:0},yGap:{type:[Number,String],default:0}},setup(e){let{mergedClsPrefixRef:n,mergedBreakpointsRef:r}=V(e),i=/^\d+$/,a=C(void 0),o=G(r?.value||Fe),s=j(()=>!!(e.itemResponsive||!i.test(e.cols.toString())||!i.test(e.xGap.toString())||!i.test(e.yGap.toString()))),c=_(()=>{if(s.value)return e.responsive===`self`?a.value:o.value}),l=j(()=>Number(F(e.cols.toString(),c.value))??Z),d=j(()=>F(e.xGap.toString(),c.value)),f=j(()=>F(e.yGap.toString(),c.value)),p=e=>{a.value=e.contentRect.width},m=e=>{ue(p,e)},h=C(!1),g=_(()=>{if(e.responsive===`self`)return m}),v=C(!1),b=C();return t(()=>{let{value:e}=b;e&&e.hasAttribute(Q)&&(e.removeAttribute(Q),v.value=!0)}),u(Y,{layoutShiftDisabledRef:y(e,`layoutShiftDisabled`),isSsrRef:v,itemStyleRef:y(e,`itemStyle`),xGapRef:d,overflowRef:h}),{isSsr:!O,contentEl:b,mergedClsPrefix:n,style:_(()=>e.layoutShiftDisabled?{width:`100%`,display:`grid`,gridTemplateColumns:`repeat(${e.cols}, minmax(0, 1fr))`,columnGap:M(e.xGap),rowGap:M(e.yGap)}:{width:`100%`,display:`grid`,gridTemplateColumns:`repeat(${l.value}, minmax(0, 1fr))`,columnGap:M(d.value),rowGap:M(f.value)}),isResponsive:s,responsiveQuery:c,responsiveCols:l,handleResize:g,overflow:h}},render(){if(this.layoutShiftDisabled)return x(`div`,o({ref:`contentEl`,class:`${this.mergedClsPrefix}-grid`,style:this.style},this.$attrs),this.$slots);let e=()=>{this.overflow=!1;let e=fe(he(this)),t=[],{collapsed:n,collapsedRows:r,responsiveCols:i,responsiveQuery:a}=this;e.forEach(e=>{if(e?.type?.__GRID_ITEM__!==!0)return;if(De(e)){let n=v(e);n.props?n.props.privateShow=!1:n.props={privateShow:!1},t.push({child:n,rawChildSpan:0});return}e.dirs=e.dirs?.filter(({dir:e})=>e!==S)||null,e.dirs?.length===0&&(e.dirs=null);let n=v(e),r=Number(F(n.props?.span,a)??1);r!==0&&t.push({child:n,rawChildSpan:r})});let s=0,c=t[t.length-1]?.child;if(c?.props){let e=c.props?.suffix;e!==void 0&&e!==!1&&(s=Number(F(c.props?.span,a)??1),c.props.privateSpan=s,c.props.privateColStart=i+1-s,c.props.privateShow=c.props.privateShow??!0)}let l=0,u=!1;for(let{child:e,rawChildSpan:o}of t){if(u&&(this.overflow=!0),!u){let t=Number(F(e.props?.offset,a)??0),c=Math.min(o+t,i);if(e.props?(e.props.privateSpan=c,e.props.privateOffset=t):e.props={privateSpan:c,privateOffset:t},n){let e=l%i;c+e>i&&(l+=i-e),c+l+s>r*i?u=!0:l+=c}}u&&(e.props?e.props.privateShow!==!0&&(e.props.privateShow=!1):e.props={privateShow:!1})}return x(`div`,o({ref:`contentEl`,class:`${this.mergedClsPrefix}-grid`,style:this.style,[Q]:this.isSsr||void 0},this.$attrs),t.map(({child:e})=>e))};return this.isResponsive&&this.responsive===`self`?x(U,{onResize:this.handleResize},{default:e}):e()}}),Le=N([R(`list`,`
 --n-merged-border-color: var(--n-border-color);
 --n-merged-color: var(--n-color);
 --n-merged-color-hover: var(--n-color-hover);
 margin: 0;
 font-size: var(--n-font-size);
 transition:
 background-color .3s var(--n-bezier),
 color .3s var(--n-bezier),
 border-color .3s var(--n-bezier);
 padding: 0;
 list-style-type: none;
 color: var(--n-text-color);
 background-color: var(--n-merged-color);
 `,[P(`show-divider`,[R(`list-item`,[N(`&:not(:last-child)`,[I(`divider`,`
 background-color: var(--n-merged-border-color);
 `)])])]),P(`clickable`,[R(`list-item`,`
 cursor: pointer;
 `)]),P(`bordered`,`
 border: 1px solid var(--n-merged-border-color);
 border-radius: var(--n-border-radius);
 `),P(`hoverable`,[R(`list-item`,`
 border-radius: var(--n-border-radius);
 `,[N(`&:hover`,`
 background-color: var(--n-merged-color-hover);
 `,[I(`divider`,`
 background-color: transparent;
 `)])])]),P(`bordered, hoverable`,[R(`list-item`,`
 padding: 12px 20px;
 `),I(`header, footer`,`
 padding: 12px 20px;
 `)]),I(`header, footer`,`
 padding: 12px 0;
 box-sizing: border-box;
 transition: border-color .3s var(--n-bezier);
 `,[N(`&:not(:last-child)`,`
 border-bottom: 1px solid var(--n-merged-border-color);
 `)]),R(`list-item`,`
 position: relative;
 padding: 12px 0; 
 box-sizing: border-box;
 display: flex;
 flex-wrap: nowrap;
 align-items: center;
 transition:
 background-color .3s var(--n-bezier),
 border-color .3s var(--n-bezier);
 `,[I(`prefix`,`
 margin-right: 20px;
 flex: 0;
 `),I(`suffix`,`
 margin-left: 20px;
 flex: 0;
 `),I(`main`,`
 flex: 1;
 `),I(`divider`,`
 height: 1px;
 position: absolute;
 bottom: 0;
 left: 0;
 right: 0;
 background-color: transparent;
 transition: background-color .3s var(--n-bezier);
 pointer-events: none;
 `)])]),B(R(`list`,`
 --n-merged-color-hover: var(--n-color-hover-modal);
 --n-merged-color: var(--n-color-modal);
 --n-merged-border-color: var(--n-border-color-modal);
 `)),H(R(`list`,`
 --n-merged-color-hover: var(--n-color-hover-popover);
 --n-merged-color: var(--n-color-popover);
 --n-merged-border-color: var(--n-border-color-popover);
 `))]),Re=Object.assign(Object.assign({},L.props),{size:{type:String,default:`medium`},bordered:Boolean,clickable:Boolean,hoverable:Boolean,showDivider:{type:Boolean,default:!0}}),$=A(`n-list`),ze=i({name:`List`,props:Re,slots:Object,setup(e){let{mergedClsPrefixRef:t,inlineThemeDisabled:n,mergedRtlRef:r}=V(e),i=le(`List`,r,t),a=L(`List`,`-list`,Le,ve,e,t);u($,{showDividerRef:y(e,`showDivider`),mergedClsPrefixRef:t});let o=_(()=>{let{common:{cubicBezierEaseInOut:e},self:{fontSize:t,textColor:n,color:r,colorModal:i,colorPopover:o,borderColor:s,borderColorModal:c,borderColorPopover:l,borderRadius:u,colorHover:d,colorHoverModal:f,colorHoverPopover:p}}=a.value;return{"--n-font-size":t,"--n-bezier":e,"--n-text-color":n,"--n-color":r,"--n-border-radius":u,"--n-border-color":s,"--n-border-color-modal":c,"--n-border-color-popover":l,"--n-color-modal":i,"--n-color-popover":o,"--n-color-hover":d,"--n-color-hover-modal":f,"--n-color-hover-popover":p}}),s=n?z(`list`,void 0,o,e):void 0;return{mergedClsPrefix:t,rtlEnabled:i,cssVars:n?void 0:o,themeClass:s?.themeClass,onRender:s?.onRender}},render(){let{$slots:e,mergedClsPrefix:t,onRender:n}=this;return n?.(),x(`ul`,{class:[`${t}-list`,this.rtlEnabled&&`${t}-list--rtl`,this.bordered&&`${t}-list--bordered`,this.showDivider&&`${t}-list--show-divider`,this.hoverable&&`${t}-list--hoverable`,this.clickable&&`${t}-list--clickable`,this.themeClass],style:this.cssVars},e.header?x(`div`,{class:`${t}-list__header`},e.header()):null,e.default?.call(e),e.footer?x(`div`,{class:`${t}-list__footer`},e.footer()):null)}}),Be=i({name:`ListItem`,slots:Object,setup(){let e=b($,null);return e||re(`list-item`,"`n-list-item` must be placed in `n-list`."),{showDivider:e.showDividerRef,mergedClsPrefix:e.mergedClsPrefixRef}},render(){let{$slots:e,mergedClsPrefix:t}=this;return x(`li`,{class:`${t}-list-item`},e.prefix?x(`div`,{class:`${t}-list-item__prefix`},e.prefix()):null,e.default?x(`div`,{class:`${t}-list-item__main`},e):null,e.suffix?x(`div`,{class:`${t}-list-item__suffix`},e.suffix()):null,this.showDivider&&x(`div`,{class:`${t}-list-item__divider`}))}}),Ve={class:`flex items-center gap-24px`},He={class:`text-22px font-bold`},Ue={class:`flex items-center gap-12px`},We={class:`text-13px text-gray-500`},Ge={class:`ml-16px`},Ke={class:`text-gray-500`},qe={class:`text-12px text-gray-400`},Je={class:`flex justify-between items-start gap-12px`},Ye={class:`text-13px`},Xe={class:`text-12px text-gray-400 whitespace-nowrap`},Ze=pe(i({name:`home`,__name:`index`,setup(r){let i=de(),o=new Date,s=`${o.toLocaleDateString(`zh-CN`)} ${o.toLocaleTimeString(`zh-CN`,{hour:`2-digit`,minute:`2-digit`})}`,c=location.host,u=h({clientTotal:null,hostTotal:null,orderTotal:null,ticketTotal:null}),f=_(()=>[{title:`会员统计`,items:[{label:`注册用户总数`,value:u.clientTotal,unit:`位`}]},{title:`产品统计`,items:[{label:`产品总数`,value:u.hostTotal,unit:`个`}]},{title:`订单统计`,items:[{label:`订单总数`,value:u.orderTotal,unit:`条`}]},{title:`工单统计`,items:[{label:`工单总数`,value:u.ticketTotal,unit:`单`}]}]);function v(e){if(e.error)return null;let t=e.data;return t?typeof t.count==`number`?t.count:typeof t.total==`number`?t.total:Array.isArray(t.list)?t.list.length:null:null}let y=C([]),V=C(`v`+((window.__FUBI_CONSOLE__&&window.__FUBI_CONSOLE__.version)||`1.0.0`));function b(e){let t=new Date(e*1e3),n=e=>String(e).padStart(2,`0`);return`${t.getFullYear()}-${n(t.getMonth()+1)}-${n(t.getDate())}`}return t(async()=>{let[e,t,n,r,i]=await Promise.allSettled([Ce({page:1,limit:1}),Se({page:1,limit:1}),xe({page:1,limit:1}),be({page:1,limit:1}),we({page:1,limit:20,_t:Date.now()})]);e.status===`fulfilled`&&(u.clientTotal=v(e.value)),t.status===`fulfilled`&&(u.hostTotal=v(t.value)),n.status===`fulfilled`&&(u.orderTotal=v(n.value)),r.status===`fulfilled`&&(u.ticketTotal=v(r.value)),i.status===`fulfilled`&&!i.value.error&&(V.value=`v`+(i.value.data?.version||(window.__FUBI_CONSOLE__&&window.__FUBI_CONSOLE__.version)||`1.0.0`),y.value=(i.value.data?.list||[]).map(e=>({id:e.id,title:e.title,create_time:Number(e.create_time)||0})))}),(t,r)=>{let o=Ne,u=me,h=oe,_=_e,v=Pe,x=Ie,S=ge,C=Be,O=ze,k=ie;return a(),w(_,{vertical:``,size:16},{default:e(()=>[E(u,{bordered:!1,class:`card-wrapper welcome-card`},{default:e(()=>[p(`div`,Ve,[E(o,{round:``,size:72,class:`bg-#1677FF text-24px font-bold`},{default:e(()=>[n(l((T(i).userInfo.userName||`A`).slice(0,1).toUpperCase()),1)]),_:1}),p(`div`,null,[p(`div`,He,` 欢迎回来，`+l(T(i).userInfo.userName),1),p(`div`,{class:`mt-8px text-13px text-gray-400`},` 上次登录时间：`+l(s))])])]),_:1}),E(x,{"x-gap":16,"y-gap":16,responsive:`screen`,"item-responsive":``},{default:e(()=>[E(v,{span:`24 m:16`},{default:e(()=>[E(_,{vertical:``,size:16},{default:e(()=>[E(u,{bordered:!1,class:`card-wrapper`,title:`系统信息`},{default:e(()=>[E(_,{vertical:``,size:10},{default:e(()=>[p(`div`,Ue,[r[1]||=p(`span`,{class:`text-18px font-bold`},`Fubiyun 管理控制台`,-1),E(h,{type:`success`,size:`small`,round:``},{default:e(()=>[...r[0]||=[n(`运行中`,-1)]]),_:1})]),p(`div`,We,[r[3]||=n(` 主题版本：`,-1),E(h,{size:`small`},{default:e(()=>[...r[2]||=[n(l(V.value),-1)]]),_:1}),p(`span`,Ge,`授权域名：`+l(T(c)),1)])]),_:1})]),_:1}),E(u,{bordered:!1,class:`card-wrapper`,title:`系统数据统计`},{default:e(()=>[E(x,{"x-gap":16,"y-gap":16,responsive:`screen`,"item-responsive":``},{default:e(()=>[(a(!0),m(g,null,d(f.value,t=>(a(),w(v,{key:t.title,span:`24 s:12 m:6`},{default:e(()=>[E(u,{embedded:``,title:t.title,class:`text-13px`},{default:e(()=>[(a(!0),m(g,null,d(t.items,e=>(a(),m(`div`,{key:e.label,class:`flex justify-between items-center`},[p(`span`,Ke,l(e.label),1),p(`span`,{class:D([`text-22px font-bold`,e.value===null?`text-gray-300`:`text-#1677FF`])},[n(l(e.value===null?`—`:e.value)+` `,1),p(`span`,qe,l(e.unit),1)],2)]))),128))]),_:2},1032,[`title`])]),_:2},1024))),128))]),_:1})]),_:1})]),_:1})]),_:1}),E(v,{span:`24 m:8`},{default:e(()=>[E(u,{bordered:!1,class:`card-wrapper`,title:`主题版本公告`},{default:e(()=>[y.value.length?(a(),w(O,{key:0,"show-divider":!1},{default:e(()=>[(a(!0),m(g,null,d(y.value,t=>(a(),w(C,{key:t.id},{default:e(()=>[p(`div`,Je,[p(`span`,{class:`flex-1 text-13px`,style:{"white-space":`normal`,"word-break":`break-word`,"line-height":`1.5`}},l(t.title),1),p(`span`,Xe,l(b(t.create_time)),1)])]),_:2},1024))),128))]),_:1})):(a(),w(k,{key:1,description:`暂无公告`}))]),_:1})]),_:1})]),_:1})]),_:1})}}}),[[`__scopeId`,`data-v-f3b722d1`]]);export{Ze as default};