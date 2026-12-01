var e=31.5,t=[`#5227FF`,`#FF9FFC`,`#B497CF`],n={capsule:0,sphere:1,box:2,tetrahedron:3},r={conic:0,radial:1,random:2},i=`#version 300 es
precision highp float;
layout(location = 0) in vec2 aCorner;
layout(location = 1) in vec4 aParticle;
layout(location = 2) in vec4 aSeed;
uniform vec2 uSize;
uniform float uPixel;
uniform vec2 uCursor;
uniform float uRing;
uniform float uBand;
uniform float uParticle;
uniform float uAmbient;
uniform float uTime;
uniform float uPulse;
uniform float uVariance;
uniform float uDepth;
uniform float uShape;
uniform float uColorMode;
uniform float uStops;
uniform float uHue;
uniform float uReveal;
uniform float uStreak;
uniform float uCharge;
out vec2 vLocal;
out vec2 vBounds;
out float vU;
out float vAlpha;
out float vSoft;

void main() {
  vec2 rel = aParticle.xy - uCursor;
  float dist = length(rel);
  vec2 radial = dist > 1e-3 ? rel / dist : vec2(1.0, 0.0);
  vec2 dir = radial;
  float speed = length(aParticle.zw);
  float streak = clamp(speed / uStreak, 0.0, 2.5);
  if (speed > 1e-3) {
    vec2 heading = aParticle.zw / speed * sign(dot(aParticle.zw, radial) + 1e-4);
    dir = normalize(mix(radial, heading, smoothstep(0.0, 1.0, streak)));
  }
  float ring = exp(-pow((dist - uRing) / uBand, 2.0));
  float z = aSeed.x;
  float depth = 1.0 + z * 0.32 * uDepth;
  float pulse = 1.0 + sin(uTime * uPulse + aSeed.y) * 0.22 * uVariance;
  float grow = uAmbient + (1.0 - uAmbient) * ring;
  float size = uParticle * depth * pulse * (0.85 + 0.3 * aSeed.w) * (1.0 + uCharge * 0.25 * ring);
  vec2 bounds;
  if (uShape < 0.5) {
    float width = size * 0.17 * mix(0.55, 1.0, ring);
    bounds = vec2(max(width, size * 0.5 * grow) * (1.0 + streak * 1.2), width);
  } else if (uShape < 1.5) {
    bounds = vec2(size * 0.22 * mix(0.45, 1.0, grow));
  } else {
    bounds = vec2(size * 0.26 * mix(0.45, 1.0, grow));
  }
  float soft = 1.0 + max(-z, 0.0) * 1.6 * uDepth;
  vec2 local = aCorner * (bounds + soft * 1.5 / uPixel);
  vec2 world = aParticle.xy + dir * local.x + vec2(-dir.y, dir.x) * local.y;
  gl_Position = vec4(world.x / uSize.x * 2.0 - 1.0, 1.0 - world.y / uSize.y * 2.0, 0.0, 1.0);
  vLocal = local * uPixel;
  vBounds = bounds * uPixel;
  vSoft = soft;
  if (uColorMode < 0.5) {
    vU = atan(radial.y, radial.x) / 6.28318530718 + uHue + (aSeed.z - 0.5) * 0.06;
  } else if (uColorMode < 1.5) {
    vU = clamp(dist / (uRing * 2.4), 0.0, 1.0) + (aSeed.z - 0.5) * 0.06;
  } else {
    vU = floor(aSeed.z * uStops) / max(uStops - 1.0, 1.0);
  }
  float fog = 1.0 - max(-z, 0.0) * 0.35 * uDepth;
  vAlpha = mix(uAmbient, 1.0, ring) * fog * uReveal;
}`,a=`#version 300 es
precision highp float;
uniform sampler2D uPalette;
uniform float uShape;
uniform float uColorMode;
uniform float uOpacity;
in vec2 vLocal;
in vec2 vBounds;
in float vU;
in float vAlpha;
in float vSoft;
out vec4 fragColor;

void main() {
  vec2 p = vLocal;
  float d;
  if (uShape < 0.5) {
    float r = vBounds.y;
    d = length(vec2(max(abs(p.x) - max(vBounds.x - r, 0.0), 0.0), p.y)) - r;
  } else if (uShape < 1.5) {
    d = length(p) - vBounds.x;
  } else if (uShape < 2.5) {
    float r = vBounds.x * 0.28;
    vec2 q = abs(p) - (vBounds - r);
    d = length(max(q, 0.0)) + min(max(q.x, q.y), 0.0) - r;
  } else {
    float r = vBounds.x * 1.15;
    vec2 q = vec2(r * 0.5774 - p.x, abs(p.y));
    d = max(dot(q, vec2(0.5, 0.8660254)) - r * 0.5, -q.x - r * 0.5) * 1.2;
  }
  float alpha = clamp(0.5 - d / vSoft, 0.0, 1.0) * vAlpha * uOpacity;
  if (alpha < 0.002) discard;
  vec3 color = texture(uPalette, vec2(uColorMode < 0.5 ? fract(vU) : vU, uColorMode < 0.5 ? 0.25 : 0.75)).rgb;
  fragColor = vec4(color * alpha, alpha);
}`,o=(e,t,n)=>Math.min(n,Math.max(t,e)),s=e=>{let t=String(e||``).trim(),n=/^#?([0-9a-f]{3}|[0-9a-f]{6})$/i.exec(t);if(n){let e=n[1].length===3?n[1].replace(/./g,e=>e+e):n[1];return[0,2,4].map(t=>parseInt(e.slice(t,t+2),16)/255)}let r=/^rgba?\(\s*([\d.]+)[\s,]+([\d.]+)[\s,]+([\d.]+)/i.exec(t);return r?[r[1],r[2],r[3]].map(e=>o(parseFloat(e)/255,0,1)):null},c=e=>e<=.04045?e/12.92:((e+.055)/1.055)**2.4,l=e=>e<=.0031308?e*12.92:1.055*Math.max(e,0)**(1/2.4)-.055,u=e=>{let[t,n,r]=e.map(c),i=Math.cbrt(.4122214708*t+.5363325363*n+.0514459929*r),a=Math.cbrt(.2119034982*t+.6806995451*n+.1073969566*r),o=Math.cbrt(.0883024619*t+.2817188376*n+.6299787005*r);return[.2104542553*i+.793617785*a-.0040720468*o,1.9779984951*i-2.428592205*a+.4505937099*o,.0259040371*i+.7827717662*a-.808675766*o]},d=([e,t,n])=>{let r=(e+.3963377774*t+.2158037573*n)**3,i=(e-.1055613458*t-.0638541728*n)**3,a=(e-.0894841775*t-1.291485548*n)**3;return[4.0767416621*r-3.3077115913*i+.2309699292*a,-1.2684380046*r+2.6097574011*i-.3413193965*a,-.0041960863*r-.7034186147*i+1.707614701*a].map(e=>o(l(e),0,1))},f=(e,t)=>{let n=[];e.forEach(e=>{let r=s(e);if(!r)return;let i=u(r),a=Math.atan2(i[2],i[1])*180/Math.PI,c=o(1-Math.abs(a-85)/40,0,1),l=.62+.14*c*c*(3-2*c);if(t&&i[0]>l){let e=1+(i[0]-l)*1.6;n.push([l,i[1]*e,i[2]*e])}else n.push(i)}),n.length||n.push(u(t?[.1,.1,.12]:[1,1,1]));let r=new Uint8Array(2048);return[[...n,n[0]],n.length>1?n:[n[0],n[0]]].forEach((e,t)=>{for(let n=0;n<256;n++){let i=n/(256-(t===0?0:1))*(e.length-1),a=Math.min(Math.floor(i),e.length-2),o=i-a,s=o*o*(3-2*o),c=e[a],l=e[a+1],u=Math.hypot(c[1],c[2])*(1-s)+Math.hypot(l[1],l[2])*s,f=c[1]+(l[1]-c[1])*s,p=c[2]+(l[2]-c[2])*s,m=Math.hypot(f,p),h=m>1e-4?u/m:0,g=d([c[0]+(l[0]-c[0])*s,f*h,p*h]);for(let e=0;e<3;e++)r[(t*256+n)*4+e]=Math.round(g[e]*255);r[(t*256+n)*4+3]=255}}),r},p=e=>()=>{e|=0,e=e+1831565813|0;let t=Math.imul(e^e>>>15,1|e);return t=t+Math.imul(t^t>>>7,61|t)^t,((t^t>>>14)>>>0)/4294967296},m=(e,t,n)=>{let r=e.createShader(t);return r?(e.shaderSource(r,n),e.compileShader(r),r):null},h=e=>{let t=m(e,e.VERTEX_SHADER,i),n=m(e,e.FRAGMENT_SHADER,a),r=t&&n?e.createProgram():null;return!t||!n||!r?(t&&e.deleteShader(t),n&&e.deleteShader(n),null):(e.attachShader(r,t),e.attachShader(r,n),e.linkProgram(r),{program:r,vertex:t,fragment:n})},g=(e,{program:t,vertex:n,fragment:r})=>{let i=e.getProgramParameter(t,e.LINK_STATUS);if(!i){let i=!0;for(let t of[n,r])e.getShaderParameter(t,e.COMPILE_STATUS)||(console.error(e.getShaderInfoLog(t)),i=!1);i&&console.error(e.getProgramInfoLog(t))}if(e.deleteShader(n),e.deleteShader(r),!i)return e.deleteProgram(t),null;let a={},o=e.getProgramParameter(t,e.ACTIVE_UNIFORMS);for(let n=0;n<o;n++){let r=e.getActiveUniform(t,n);r&&(a[r.name]=e.getUniformLocation(t,r.name))}return{program:t,uniforms:a}},_=(e,t,n)=>{t&&e.getProgramParameter(n.program,t.COMPLETION_STATUS_KHR)===!1?requestAnimationFrame(()=>_(e,t,n)):(e.deleteShader(n.vertex),e.deleteShader(n.fragment),e.deleteProgram(n.program))},v=(e={})=>{let{count:i=1500,magnetRadius:a=9,ringRadius:s=7,waveSpeed:c=.4,waveAmplitude:l=1,waveCount:u=3,particleSize:d=.9,lerpSpeed:f=.05,color:p,colors:m=t,colorMode:h=`conic`,colorSpeed:g=.05,autoAnimate:_=!0,particleVariance:v=1,rotationSpeed:y=0,depthFactor:b=1,pulseSpeed:x=3,particleShape:S=`capsule`,fieldStrength:C=10,ambient:w=.25,interactive:T=!0,clickBurst:E=!0,intro:D=!0,lightMode:O=!1,opacity:k=1,maxDevicePixelRatio:A=2}=e,j=p?[p]:Array.isArray(m)&&m.length?m:t;return{count:o(Math.round(i),1,2e4),magnet:Math.max(0,a),ring:Math.max(0,s),waveSpeed:c,waveAmplitude:Math.max(0,l),waveCount:Math.max(0,Math.round(u)),size:Math.max(0,d),follow:o(f,.001,1),palette:j,paletteKey:`${j.join(`,`)}|${O}`,colorMode:r[h]??r.conic,colorSpeed:g,autoAnimate:_,variance:Math.max(0,v),rotation:y,depth:Math.max(0,b),pulse:x,shape:n[S]??n.capsule,tightness:Math.max(0,C),ambient:o(w,0,1),interactive:T,clickBurst:E,intro:D,light:O,opacity:o(k,0,1),maxRatio:o(A,.5,3)}};function y(t,n={}){getComputedStyle(t).position===`static`&&(t.style.position=`relative`),t.style.overflow=`hidden`;let r=document.createElement(`canvas`);r.setAttribute(`aria-hidden`,`true`),Object.assign(r.style,{position:`absolute`,inset:`0`,display:`block`,width:`100%`,height:`100%`}),t.appendChild(r);let i={current:v(n)},a={current:null},s=0,c=null,l=()=>{let n=r.getContext(`webgl2`,{alpha:!0,premultipliedAlpha:!0,antialias:!1,depth:!1,stencil:!1,powerPreference:`high-performance`}),c=n?n.getExtension(`KHR_parallel_shader_compile`):null,l=n?h(n):null,d=n&&l&&!c?g(n,l):null;if(!n||!l||!c&&!d)return;let m=window.matchMedia(`(prefers-reduced-motion: reduce)`).matches,v=n.createVertexArray();n.bindVertexArray(v);let y=n.createBuffer();n.bindBuffer(n.ARRAY_BUFFER,y),n.bufferData(n.ARRAY_BUFFER,new Float32Array([-1,-1,1,-1,-1,1,1,1]),n.STATIC_DRAW),n.enableVertexAttribArray(0),n.vertexAttribPointer(0,2,n.FLOAT,!1,0,0);let b=n.createBuffer();n.bindBuffer(n.ARRAY_BUFFER,b),n.enableVertexAttribArray(1),n.vertexAttribPointer(1,4,n.FLOAT,!1,0,0),n.vertexAttribDivisor(1,1);let x=n.createBuffer();n.bindBuffer(n.ARRAY_BUFFER,x),n.enableVertexAttribArray(2),n.vertexAttribPointer(2,4,n.FLOAT,!1,0,0),n.vertexAttribDivisor(2,1);let S=n.createTexture();n.bindTexture(n.TEXTURE_2D,S),n.texParameteri(n.TEXTURE_2D,n.TEXTURE_MIN_FILTER,n.LINEAR),n.texParameteri(n.TEXTURE_2D,n.TEXTURE_MAG_FILTER,n.LINEAR),n.texParameteri(n.TEXTURE_2D,n.TEXTURE_WRAP_S,n.REPEAT),n.texParameteri(n.TEXTURE_2D,n.TEXTURE_WRAP_T,n.CLAMP_TO_EDGE);let C={width:1,height:1,ratio:1},w={x:0,y:0,vx:0,vy:0,tx:0,ty:0,ready:!1},T={x:0,y:0,inside:!1,down:!1,moved:-1/0},E=null,D=``,O=0,k=0,A=0,j=i.current.intro&&!m&&s===0?0:1/0,M=0,N=0,P=!0,F=document.visibilityState!==`hidden`,I=!1,L=e=>{e.paletteKey!==D&&(D=e.paletteKey,n.bindTexture(n.TEXTURE_2D,S),n.texImage2D(n.TEXTURE_2D,0,n.RGBA8,256,2,0,n.RGBA,n.UNSIGNED_BYTE,f(e.palette,e.light)))},R=(e,t,r,i)=>{let a=p(1337),o=.06,s=t*1.12,c=r*1.12,l=Math.max(1,Math.ceil(Math.sqrt(e*s/c))),u=Math.max(1,Math.ceil(e/l)),d=Array.from({length:l*u},(e,t)=>t);for(let e=d.length-1;e>0;e--){let t=Math.floor(a()*(e+1));[d[e],d[t]]=[d[t],d[e]]}let f=Array.from({length:e},()=>a()*2-1).sort((e,t)=>e-t),m={total:e,width:t,height:r,homeX:new Float32Array(e),homeY:new Float32Array(e),band:new Float32Array(e),phase:new Float32Array(e),agility:new Float32Array(e),delay:new Float32Array(e),orbit:new Float32Array(e),x:new Float32Array(e),y:new Float32Array(e),vx:new Float32Array(e),vy:new Float32Array(e),particles:new Float32Array(e*4),seeds:new Float32Array(e*4)};for(let n=0;n<e;n++){let e=d[n],p=-t*o+(e%l+.5+(a()-.5)*.85)/l*s,h=-r*o+(Math.floor(e/l)+.5+(a()-.5)*.85)/u*c;m.homeX[n]=p,m.homeY[n]=h,m.band[n]=a()*2-1,m.phase[n]=a()*Math.PI*2,m.agility[n]=.75+a()*.5,m.delay[n]=a(),i&&n<i.total?(m.x[n]=i.x[n]/i.width*t,m.y[n]=i.y[n]/i.height*r,m.vx[n]=i.vx[n],m.vy[n]=i.vy[n],m.orbit[n]=i.orbit[n]):(m.x[n]=p,m.y[n]=j===0?h+r*(.45+m.delay[n]*.4):h),m.seeds[n*4]=f[n],m.seeds[n*4+1]=m.phase[n],m.seeds[n*4+2]=a(),m.seeds[n*4+3]=a()}return n.bindBuffer(n.ARRAY_BUFFER,x),n.bufferData(n.ARRAY_BUFFER,m.seeds,n.STATIC_DRAW),n.bindBuffer(n.ARRAY_BUFFER,b),n.bufferData(n.ARRAY_BUFFER,m.particles.byteLength,n.DYNAMIC_DRAW),m},z=!1,B=()=>{let e=i.current,n=t.getBoundingClientRect(),a=Math.max(1,n.width),o=Math.max(1,n.height),s=Math.min(window.devicePixelRatio||1,e.maxRatio,Math.sqrt(24e5/(a*o))),c=Math.max(1,Math.round(a*s)),l=Math.max(1,Math.round(o*s));(r.width!==c||r.height!==l)&&(r.width=c,r.height=l),C.width=a,C.height=o,C.ratio=c/a,w.ready||=(w.x=w.tx=a/2,w.y=w.ty=o/2,!0),(!E||E.total!==e.count||Math.abs(E.width-a)>.5||Math.abs(E.height-o)>.5)&&(E=R(e.count,a,o,E))},V=()=>{z=!0,G()},H=(t,n)=>{if(!E)return;let r=C.height/e,i=t.ring*r*(1-.38*A),a=Math.max(t.magnet*r,1),s=5/(t.tightness+.1)*r,c=t.waveAmplitude*r*.5,l=2.2+t.follow*80,u=(t.rotation+A*3)*(m?.3:1),d=C.width/2,f=C.height/2,p=a*.18,{homeX:h,homeY:g,band:_,phase:v,agility:y,delay:b,orbit:x,x:S,y:T,vx:D,vy:k,particles:M,seeds:N,total:P}=E;for(let e=0;e<P;e++){let m=1-N[e*4]*.12*t.depth,C=d+(w.x-d)*m,E=f+(w.y-f)*m,A=h[e],P=g[e]+Math.sin(O*.7+v[e])*r*.12*t.waveAmplitude,F=A-C,I=P-E,L=Math.sqrt(F*F+I*I),R=1-o((L-(a-p))/(p*2),0,1),z=R*R*(3-2*R),B=x[e]+u*z*n;B-=Math.atan2(Math.sin(B),Math.cos(B))*(1-z)*Math.min(1,n*2.5),x[e]=B;let V=A,H=P;if(z>0||Math.abs(B)>1e-4){let n=Math.atan2(I,F)+B,r=L+(i+c*(.6*Math.sin(n*t.waveCount-O*t.waveSpeed*2)+.4*Math.sin(v[e]+O*t.waveSpeed*1.3))+_[e]*s-L)*z;V=C+Math.cos(n)*r,H=E+Math.sin(n)*r}let U=j<b[e]*.9?0:l*y[e],W=1.64*U,G=U*U,K=Math.min(4,Math.max(1,Math.ceil(U*n*2))),q=n/K;for(let t=0;t<K;t++)D[e]+=((V-S[e])*G-D[e]*W)*q,k[e]+=((H-T[e])*G-k[e]*W)*q,S[e]+=D[e]*q,T[e]+=k[e]*q;M[e*4]=S[e],M[e*4+1]=T[e],M[e*4+2]=D[e],M[e*4+3]=k[e]}},U=(t,n)=>{if(!E)return;let r=C.height/e,i=Math.max(t.magnet,t.ring)*r*1.8,{x:a,y:o,vx:s,vy:c,agility:l,total:u}=E;for(let e=0;e<u;e++){let t=a[e]-w.x,u=o[e]-w.y,d=Math.sqrt(t*t+u*u)+.001,f=r*110*n*Math.exp(-((d/i)**2))*l[e];s[e]+=t/d*f,c[e]+=u/d*f}},W=t=>{if(M=0,!d){if(I||!c||n.isContextLost())return;if(!n.getProgramParameter(l.program,c.COMPLETION_STATUS_KHR)){N=Math.max(N,t),P&&F&&(M=requestAnimationFrame(W));return}if(d=g(n,l),!d){I=!0;return}}if(z&&(z=!1,B()),I||!E)return;let a=i.current;L(a);let s=o((t-N)/1e3||0,0,1/30);N=Math.max(N,t);let u=m?.3:1;O+=s*u,k+=s*a.colorSpeed*u,j<3&&(j+=s),A=T.down?Math.min(1,A+s/.9):Math.max(0,A-s*4);let f=performance.now()-T.moved>2e3||!T.inside;a.autoAnimate&&!m&&(f||!a.interactive)?(w.tx=C.width/2+Math.sin(O*.5)*(C.width/4),w.ty=C.height/2+Math.cos(O)*(C.height/4)):a.interactive&&T.inside&&(w.tx=T.x,w.ty=T.y),w.vx+=((w.tx-w.x)*49-w.vx*14)*s,w.vy+=((w.ty-w.y)*49-w.vy*14)*s,w.x+=w.vx*s,w.y+=w.vy*s,H(a,s);let p=C.height/e;n.viewport(0,0,r.width,r.height),n.clearColor(0,0,0,0),n.clear(n.COLOR_BUFFER_BIT),n.enable(n.BLEND),n.blendFunc(n.ONE,n.ONE_MINUS_SRC_ALPHA),n.useProgram(d.program),n.bindVertexArray(v),n.bindBuffer(n.ARRAY_BUFFER,b),n.bufferSubData(n.ARRAY_BUFFER,0,E.particles);let h=d.uniforms;n.activeTexture(n.TEXTURE0),n.bindTexture(n.TEXTURE_2D,S),n.uniform1i(h.uPalette,0),n.uniform2f(h.uSize,C.width,C.height),n.uniform1f(h.uPixel,C.ratio),n.uniform2f(h.uCursor,w.x,w.y),n.uniform1f(h.uRing,a.ring*p*(1-.38*A)),n.uniform1f(h.uBand,Math.max(p*6,1)),n.uniform1f(h.uParticle,a.size*p*.6),n.uniform1f(h.uAmbient,a.ambient),n.uniform1f(h.uTime,O),n.uniform1f(h.uPulse,a.pulse),n.uniform1f(h.uVariance,a.variance),n.uniform1f(h.uDepth,a.depth),n.uniform1f(h.uShape,a.shape),n.uniform1f(h.uColorMode,a.colorMode),n.uniform1f(h.uStops,a.palette.length),n.uniform1f(h.uHue,k),n.uniform1f(h.uReveal,j<3?o(j/.6,0,1):1),n.uniform1f(h.uStreak,p*30),n.uniform1f(h.uCharge,A),n.uniform1f(h.uOpacity,a.opacity),n.drawArraysInstanced(n.TRIANGLE_STRIP,0,4,E.total),P&&F&&(M=requestAnimationFrame(W))},G=()=>{!M&&!I&&P&&F&&(N=performance.now(),M=requestAnimationFrame(W))};a.current=()=>{V(),G()};let K=e=>{let n=t.getBoundingClientRect();return{x:e.clientX-n.left,y:e.clientY-n.top,inside:e.clientX>=n.left&&e.clientX<=n.right&&e.clientY>=n.top&&e.clientY<=n.bottom}},q=e=>{let t=K(e);T.inside=t.inside,t.inside&&(T.x=t.x,T.y=t.y,T.moved=performance.now())},J=e=>{let t=i.current,n=K(e);n.inside&&t.interactive&&(T.x=n.x,T.y=n.y,T.inside=!0,T.moved=performance.now(),t.clickBurst&&!m&&(T.down=!0))},Y=e=>{T.down&&U(i.current,.45+A),T.down=!1,e.pointerType!==`mouse`&&(T.inside=!1)},X=()=>{T.inside=!1,T.down=!1};window.addEventListener(`pointermove`,q,{passive:!0}),window.addEventListener(`pointerdown`,J,{passive:!0}),window.addEventListener(`pointerup`,Y,{passive:!0}),window.addEventListener(`pointercancel`,Y,{passive:!0}),document.documentElement.addEventListener(`pointerleave`,X);let Z=e=>{e.preventDefault(),I=!0,cancelAnimationFrame(M),M=0},Q=()=>u(e=>e+1);r.addEventListener(`webglcontextlost`,Z),r.addEventListener(`webglcontextrestored`,Q);let $=new ResizeObserver(()=>{V(),G()});$.observe(t);let ee=new IntersectionObserver(e=>{P=e.some(e=>e.isIntersecting),G()});ee.observe(t);let te=()=>{F=document.visibilityState!==`hidden`,G()};return document.addEventListener(`visibilitychange`,te),V(),G(),()=>{cancelAnimationFrame(M),a.current=null,$.disconnect(),ee.disconnect(),window.removeEventListener(`pointermove`,q),window.removeEventListener(`pointerdown`,J),window.removeEventListener(`pointerup`,Y),window.removeEventListener(`pointercancel`,Y),document.documentElement.removeEventListener(`pointerleave`,X),document.removeEventListener(`visibilitychange`,te),r.removeEventListener(`webglcontextlost`,Z),r.removeEventListener(`webglcontextrestored`,Q),n.isContextLost()||(n.deleteBuffer(y),n.deleteBuffer(b),n.deleteBuffer(x),n.deleteTexture(S),n.deleteVertexArray(v),r.isConnected?I||_(n,c,l):n.getExtension(`WEBGL_lose_context`)?.loseContext())}},u=e=>{s=e(s),c&&c(),c=l()||null};return c=l()||null,{update(e={}){i.current=v({...n,...e}),a.current&&a.current()},destroy(){c&&c(),c=null,r.remove()}}}export{y as mountAntigravity};