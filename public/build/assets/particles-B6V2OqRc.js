var e={circle:0,square:1,ring:2,sparkle:3},t={parallax:0,repel:1,attract:2},n={none:0,up:1,down:2,forward:3},r=2e4,i=900,a=9e3,o=4,s=10,c=1/Math.tan(7.5*Math.PI/180),l=.1,u=100,d=1.8,f=1.5,p=520,m=46,h=`#version 300 es
precision highp float;
layout(location = 0) in vec2 aCorner;
layout(location = 1) in vec3 aPosition;
layout(location = 2) in vec4 aRandom;
layout(location = 3) in vec3 aColor;
uniform mat3 uRotation;
uniform vec3 uOffset;
uniform float uSpread;
uniform float uTime;
uniform float uCamera;
uniform float uAspect;
uniform vec2 uView;
uniform float uRatio;
uniform float uSize;
uniform float uRandomness;
uniform float uBlur;
uniform float uFocus;
uniform float uGlow;
uniform float uTwinkle;
uniform int uShape;
uniform int uDrift;
uniform float uTravel;
uniform vec4 uPointer;
uniform int uEffect;
uniform float uStrength;
uniform vec4 uBursts[${o}];
uniform int uBurstCount;
uniform float uReveal;
out vec2 vLocal;
out float vRadius;
out float vBlur;
out float vAlpha;
out float vHalo;
out float vSeed;
out vec3 vColor;

vec3 bob(vec4 r, float t) {
  return vec3(
    sin(t * r.z + 6.28 * r.w) * mix(0.1, 1.5, r.x),
    sin(t * r.y + 6.28 * r.x) * mix(0.1, 1.5, r.w),
    sin(t * r.w + 6.28 * r.y) * mix(0.1, 1.5, r.z)
  );
}

void main() {
  vec3 pos = aPosition * uSpread;
  pos.z *= ${s.toFixed(1)};
  vec3 wobble = bob(aRandom, uTime);
  vec3 world = uRotation * pos + uOffset + wobble;
  float edge = 1.0;
  if (uDrift == 1 || uDrift == 2) {
    float span = uSpread * 2.0 + 3.0;
    float k = mod(aRandom.w * span + uOffset.y + wobble.y + (uDrift == 1 ? uTravel : -uTravel), span);
    world.y = k - span * 0.5;
    edge = smoothstep(0.0, span * 0.12, k) * smoothstep(span, span * 0.88, k);
  } else if (uDrift == 3) {
    float span = uSpread * ${s.toFixed(1)} * 2.0 + 3.0;
    float k = mod(aRandom.y * span + uOffset.z + wobble.z + uTravel, span);
    world.z = k - span * 0.5;
    edge = smoothstep(0.0, span * 0.1, k);
  }
  vec3 view = world - vec3(0.0, 0.0, uCamera);
  float dist = length(view);
  float ahead = -view.z;
  if (ahead < ${l.toFixed(2)} || ahead > ${u.toFixed(1)}) {
    gl_Position = vec4(2.0, 2.0, 2.0, 1.0);
    return;
  }
  edge *= smoothstep(1.0, 4.0, ahead);
  vec2 ndc = vec2(view.x * ${c.toFixed(6)} / uAspect, view.y * ${c.toFixed(6)}) / ahead;
  vec2 screen = (ndc * 0.5 + 0.5) * uView;

  vec2 shift = vec2(0.0);
  float flash = 0.0;
  if (uEffect != 0 && uPointer.z > 0.001) {
    vec2 delta = screen - uPointer.xy;
    float reach = length(delta);
    float falloff = exp(-dot(delta, delta) / (uPointer.w * uPointer.w));
    vec2 away = reach > 0.001 ? delta / reach : vec2(0.0);
    shift += (uEffect == 1 ? away * uPointer.w * 0.5 : -delta * 0.6) * falloff * uStrength * uPointer.z;
  }
  for (int i = 0; i < ${o}; i++) {
    if (i >= uBurstCount) break;
    vec4 burst = uBursts[i];
    vec2 delta = screen - burst.xy;
    float reach = length(delta);
    float wave = exp(-pow((reach - burst.z * ${p.toFixed(1)}) / ${m.toFixed(1)}, 2.0));
    vec2 away = reach > 0.001 ? delta / reach : vec2(0.0);
    float fade = (1.0 - burst.z) * (1.0 - burst.z) * burst.w;
    shift += away * wave * fade * 56.0 * smoothstep(0.0, 30.0, reach);
    flash += wave * fade;
  }
  screen += shift;

  float diameter = (uRandomness <= 0.0 ? uSize : uSize * (1.0 + uRandomness * (aRandom.x - 0.5)) / dist) * (1.0 + min(flash, 1.0) * 0.6);
  float device = diameter * uRatio;
  float radius = max(diameter, 1.0 / uRatio) * 0.5;
  float coverage = min(1.0, device * device);
  float blur = uBlur * max(uFocus - dist, 0.0) / max(dist, 1.0);
  float halo = uGlow > 0.0 ? radius * 2.5 + 2.0 : 0.0;
  float extent = radius * (uShape == 3 ? 1.6 : 1.0) + blur + halo + 1.5;

  float twinkle = 1.0 - uTwinkle * 0.6 * (0.5 + 0.5 * sin(uTime * (6.0 + aRandom.y * 14.0) + aRandom.w * 40.0));
  float far = smoothstep(${u.toFixed(1)}, ${(u*.9).toFixed(1)}, ahead);
  float focus = radius / (radius + blur);
  float reveal = clamp(uReveal * 1.6 - aRandom.z * 0.6, 0.0, 1.0);

  vLocal = aCorner * extent;
  vRadius = radius;
  vBlur = blur;
  vHalo = halo;
  vSeed = aRandom.y;
  vAlpha = min(1.0, coverage * twinkle * (1.0 + flash * 1.4)) * far * edge * max(focus, 0.35) * reveal * reveal;
  vColor = aColor;
  gl_Position = vec4((screen + aCorner * extent) / uView * 2.0 - 1.0, 0.0, 1.0);
}`,g=`#version 300 es
precision highp float;
precision highp int;
uniform int uShape;
uniform float uGlow;
uniform float uRatio;
uniform float uTime;
uniform float uSoft;
uniform float uShimmer;
uniform float uOpacity;
in vec2 vLocal;
in float vRadius;
in float vBlur;
in float vAlpha;
in float vHalo;
in float vSeed;
in vec3 vColor;
out vec4 outColor;

float ray(vec2 q, float aa) {
  float width = 0.14 * max(0.0, 1.0 - q.x);
  return (1.0 - smoothstep(width - aa, width + aa, q.y)) * step(q.x, 1.0);
}

void main() {
  float soft = vBlur + 0.7 / uRatio + vRadius * uSoft;
  float d = length(vLocal);
  float shape;
  if (uShape == 1) {
    float box = max(abs(vLocal.x), abs(vLocal.y));
    shape = 1.0 - smoothstep(vRadius * 0.86 - soft, vRadius * 0.86 + soft, box);
  } else if (uShape == 2) {
    float edge = max(vRadius * 0.22, 0.6 / uRatio);
    shape = 1.0 - smoothstep(edge - soft, edge + soft, abs(d - vRadius * 0.8));
  } else if (uShape == 3) {
    float reach = vRadius * 1.6;
    vec2 q = abs(vLocal) / max(reach, 0.0001);
    float aa = soft / max(reach, 0.0001);
    shape = max(max(ray(q, aa), ray(q.yx, aa)), 1.0 - smoothstep(vRadius * 0.32 - soft, vRadius * 0.32 + soft, d));
  } else {
    shape = 1.0 - smoothstep(vRadius - soft, vRadius + soft, d);
  }
  float halo = vHalo > 0.0 ? exp(-d / (vHalo * 0.35)) * uGlow * 0.4 : 0.0;
  float alpha = clamp(shape + halo * (1.0 - shape), 0.0, 1.0) * vAlpha * uOpacity * (1.0 - uSoft);
  if (alpha < 0.002) discard;
  vec2 uv = vLocal / max(vRadius * 2.0, 0.0001) + 0.5;
  vec3 color = clamp(vColor + uShimmer * 0.2 * sin(uv.yxx + uTime + vSeed * 6.28), 0.0, 1.0);
  outColor = vec4(color * alpha, alpha);
}`,_=`#version 300 es
precision highp float;
layout(location = 0) in vec2 aCorner;
layout(location = 1) in vec4 aEnds;
layout(location = 2) in vec4 aTint;
uniform vec2 uView;
uniform float uRatio;
uniform float uWidth;
out float vAcross;
out float vHalf;
out vec4 vTint;

void main() {
  vec2 a = aEnds.xy;
  vec2 b = aEnds.zw;
  vec2 along = b - a;
  float span = max(length(along), 0.0001);
  vec2 normal = vec2(-along.y, along.x) / span;
  float reach = uWidth * 0.5 + 1.0 / uRatio;
  vec2 point = mix(a, b, aCorner.x * 0.5 + 0.5) + normal * aCorner.y * reach;
  vAcross = aCorner.y * reach;
  vHalf = uWidth * 0.5;
  vTint = aTint;
  gl_Position = vec4(point / uView * 2.0 - 1.0, 0.0, 1.0);
}`,v=`#version 300 es
precision highp float;
uniform float uRatio;
uniform float uOpacity;
in float vAcross;
in float vHalf;
in vec4 vTint;
out vec4 outColor;

void main() {
  float edge = 0.6 / uRatio;
  float cover = 1.0 - smoothstep(vHalf - edge, vHalf + edge, abs(vAcross));
  float alpha = cover * vTint.a * uOpacity;
  outColor = vec4(vTint.rgb * alpha, alpha);
}`,y=(e,t,n)=>Math.min(n,Math.max(t,e)),b=(e,t,n)=>{let r=e.createShader(t);return r?(e.shaderSource(r,n),e.compileShader(r),e.getShaderParameter(r,e.COMPILE_STATUS)?r:(e.deleteShader(r),null)):null},x=(e,t,n)=>{let r=b(e,e.VERTEX_SHADER,t),i=b(e,e.FRAGMENT_SHADER,n),a=e.createProgram();if(!r||!i||!a)return null;if(e.attachShader(a,r),e.attachShader(a,i),e.linkProgram(a),e.deleteShader(r),e.deleteShader(i),!e.getProgramParameter(a,e.LINK_STATUS))return e.deleteProgram(a),null;let o={},s=e.getProgramParameter(a,e.ACTIVE_UNIFORMS);for(let t=0;t<s;t++){let n=e.getActiveUniform(a,t);n&&(o[n.name.replace(`[0]`,``)]=e.getUniformLocation(a,n.name))}return{program:a,uniforms:o}},S=e=>{let t=e>>>0;return()=>{t=t+1831565813>>>0;let e=t;return e=Math.imul(e^e>>>15,e|1),e^=e+Math.imul(e^e>>>7,e|61),((e^e>>>14)>>>0)/4294967296}},C=e=>1-(1-y(e,0,1))**3,w=(e,t)=>(e%t+t)%t,T=(i={})=>{let{particleCount:a=200,particleSpread:o=10,speed:s=.1,particleColors:c=[`#ffffff`],moveParticlesOnHover:l=!0,particleHoverFactor:u=1,alphaParticles:d=!1,particleBaseSize:f=100,sizeRandomness:p=1,cameraDistance:m=20,disableRotation:h=!1,pixelRatio:g,shape:_=`circle`,glow:v=.5,twinkle:b=.3,depthOfField:x=0,connections:S=!1,connectionDistance:C=110,hoverEffect:w=`parallax`,hoverRadius:T=140,clickBurst:E=!0,drift:D=`none`,driftSpeed:O=1,variation:k=0,intro:A=!0,opacity:j=1,lightMode:M=!1,paused:N=!1}=i,P=(Array.isArray(c)?c:[c]).filter(Boolean).map(String);return{count:y(Math.round(a),1,r),spread:Math.max(.1,o),speed:s,colors:P.length?P:[`#ffffff`],mouse:l,hoverFactor:Math.max(0,u),soft:d,size:Math.max(0,f),randomness:Math.max(0,p),camera:Math.max(1,m),rotate:!h,dpr:g,shape:e[_]??0,glow:Math.max(0,v),twinkle:y(b,0,1),depthOfField:Math.max(0,x),connections:S,connectionDistance:Math.max(10,C),hoverEffect:t[w]??0,hoverRadius:Math.max(20,T),clickBurst:E,drift:n[D]??0,driftSpeed:O,variation:Math.max(0,Math.round(k)),intro:A,opacity:y(j,0,1),lightMode:M,paused:N}};function E(e,t={}){getComputedStyle(e).position===`static`&&(e.style.position=`relative`),e.style.overflow=`hidden`;let n=document.createElement(`canvas`);n.setAttribute(`aria-hidden`,`true`),Object.assign(n.style,{position:`absolute`,inset:`0`,display:`block`,width:`100%`,height:`100%`}),e.appendChild(n);let r={current:T(t)},b={current:null},E=(()=>{let t=n?.getContext(`webgl2`,{alpha:!0,premultipliedAlpha:!0,antialias:!1,depth:!1,stencil:!1});if(!e||!n||!t)return;let T=x(t,h,g),E=x(t,_,v);if(!T||!E)return;let D=t.createBuffer();t.bindBuffer(t.ARRAY_BUFFER,D),t.bufferData(t.ARRAY_BUFFER,new Float32Array([-1,-1,1,-1,-1,1,1,1]),t.STATIC_DRAW);let O=t.createBuffer(),k=t.createBuffer(),A=t.createBuffer(),j=t.createVertexArray();t.bindVertexArray(j),t.bindBuffer(t.ARRAY_BUFFER,D),t.enableVertexAttribArray(0),t.vertexAttribPointer(0,2,t.FLOAT,!1,0,0);let M=(e,n,r)=>{t.bindBuffer(t.ARRAY_BUFFER,e),t.enableVertexAttribArray(n),t.vertexAttribPointer(n,r,t.FLOAT,!1,0,0),t.vertexAttribDivisor(n,1)};M(O,1,3),M(k,2,4),M(A,3,3);let N=t.createBuffer(),P=new Float32Array(a*8),F=t.createVertexArray();t.bindVertexArray(F),t.bindBuffer(t.ARRAY_BUFFER,D),t.enableVertexAttribArray(0),t.vertexAttribPointer(0,2,t.FLOAT,!1,0,0),t.bindBuffer(t.ARRAY_BUFFER,N),t.bufferData(t.ARRAY_BUFFER,P.byteLength,t.DYNAMIC_DRAW),t.enableVertexAttribArray(1),t.vertexAttribPointer(1,4,t.FLOAT,!1,32,0),t.vertexAttribDivisor(1,1),t.enableVertexAttribArray(2),t.vertexAttribPointer(2,4,t.FLOAT,!1,32,16),t.vertexAttribDivisor(2,1),t.bindVertexArray(null);let I=document.createElement(`canvas`).getContext(`2d`,{willReadFrequently:!0}),L=window.matchMedia?.(`(prefers-reduced-motion: reduce)`).matches??!1,R=new Map,z=e=>{if(R.has(e))return R.get(e);let t=[1,1,1];if(I){I.clearRect(0,0,1,1),I.fillStyle=`#ffffff`,I.fillStyle=e,I.fillRect(0,0,1,1);let[n,r,i]=I.getImageData(0,0,1,1).data;t=[n/255,r/255,i/255]}return R.set(e,t),t},B=e=>{let t=e.map(e=>e**2.2),n=.2126*t[0]+.7152*t[1]+.0722*t[2],r=Math.min(1,.06/Math.max(n,1e-4));return t.map(e=>(e*r)**(1/2.2))},V={width:1,height:1,ratio:1},H={x:0,y:0,sx:0,sy:0,nx:0,ny:0,inside:!1,active:0},U={clock:0,spin:0,travel:0,offsetX:0,offsetY:0,reveal:r.current.intro&&!L?0:1},W=[],G=new Float32Array(16),K={key:``,count:0,positions:new Float32Array,randoms:new Float32Array,colors:new Float32Array},q={x:new Float32Array,y:new Float32Array,ahead:new Float32Array,alpha:new Float32Array},J=0,Y=0,X=!0,ee=e=>{let n=`${e.count}|${e.variation}|${e.colors.join(`,`)}|${+!!e.lightMode}`;if(n===K.key)return;K.key=n;let r=S(e.variation*7919+1),a=e.count,o=new Float32Array(a*3),s=new Float32Array(a*4),c=new Float32Array(a*3),l=e.colors.map(t=>e.lightMode?B(z(t)):z(t));for(let e=0;e<a;e++){let t,n,i,a;do t=r()*2-1,n=r()*2-1,i=r()*2-1,a=t*t+n*n+i*i;while(a>1||a===0);let u=Math.cbrt(r());o.set([t*u,n*u,i*u],e*3),s.set([r(),r(),r(),r()],e*4),c.set(l[Math.floor(r()*l.length)],e*3)}K.count=a,K.positions=o,K.randoms=s,K.colors=c;let u=Math.min(a,i);q.x=new Float32Array(u),q.y=new Float32Array(u),q.ahead=new Float32Array(u),q.alpha=new Float32Array(u),t.bindBuffer(t.ARRAY_BUFFER,O),t.bufferData(t.ARRAY_BUFFER,o,t.STATIC_DRAW),t.bindBuffer(t.ARRAY_BUFFER,k),t.bufferData(t.ARRAY_BUFFER,s,t.STATIC_DRAW),t.bindBuffer(t.ARRAY_BUFFER,A),t.bufferData(t.ARRAY_BUFFER,c,t.STATIC_DRAW)},te=e=>{let t=U.clock*1e3,n=e.rotate?Math.sin(t*2e-4)*.1:0,r=e.rotate?Math.cos(t*5e-4)*.15:0,i=e.rotate?U.spin:0,[a,o,s,c,l,u]=[Math.sin(n),Math.cos(n),Math.sin(r),Math.cos(r),Math.sin(i),Math.cos(i)];return[c*u+s*a*l,o*l,-s*u+c*a*l,-c*l+s*a*u,o*u,s*l+c*a*u,s*o,-a,c*o]},ne=()=>[U.offsetX,U.offsetY,-(1-C(U.reveal))*70],re=(e,t)=>{let n=Math.min(K.count,i),[r,a,o]=ne(),d=V.width/V.height,h=U.clock,g=e.hoverRadius,_=e.hoverEffect===0?0:H.active,v=e.spread*2+3,b=e.spread*s*2+3;for(let i=0;i<n;i++){let n=K.positions[i*3]*e.spread,x=K.positions[i*3+1]*e.spread,S=K.positions[i*3+2]*e.spread*s,C=K.randoms[i*4],T=K.randoms[i*4+1],E=K.randoms[i*4+2],D=K.randoms[i*4+3],O=Math.sin(h*E+6.28*D)*(.1+1.4*C),k=Math.sin(h*T+6.28*C)*(.1+1.4*D),A=Math.sin(h*D+6.28*T)*(.1+1.4*E),j=t[0]*n+t[3]*x+t[6]*S+r+O,M=t[1]*n+t[4]*x+t[7]*S+a+k,N=t[2]*n+t[5]*x+t[8]*S+o+A,P=1;if(e.drift===1||e.drift===2){let t=w(D*v+a+k+(e.drift===1?U.travel:-U.travel),v);M=t-v/2;let n=y(t/(v*.12),0,1),r=y((v-t)/(v*.12),0,1);P=n*n*(3-2*n)*r*r*(3-2*r)}else if(e.drift===3){let e=w(T*b+o+A+U.travel,b);N=e-b/2;let t=y(e/(b*.1),0,1);P=t*t*(3-2*t)}let F=e.camera-N;if(F<l||F>u){q.alpha[i]=0;continue}let I=y((F-1)/3,0,1);P*=I*I*(3-2*I);let L=j*c/d/F*.5*V.width+V.width/2,R=M*c/F*.5*V.height+V.height/2,z=0,B=0;if(_>.001){let t=L-H.sx,n=R-H.sy,r=Math.hypot(t,n),i=Math.exp(-(t*t+n*n)/(g*g))*e.hoverFactor*_;e.hoverEffect===1&&r>.001?(z+=t/r*g*.5*i,B+=n/r*g*.5*i):e.hoverEffect===2&&(z-=t*.6*i,B-=n*.6*i)}for(let e of W){let t=e.age/f,n=L-e.x,r=R-e.y,i=Math.hypot(n,r);if(i<.001)continue;let a=Math.exp(-(((i-t*p)/m)**2)),o=y(i/30,0,1),s=a*(1-t)*(1-t)*56*o*o*(3-2*o);z+=n/i*s,B+=r/i*s}L+=z,R+=B;let G=y((u-F)/(u-u*.9),0,1),J=y(U.reveal*1.6-E*.6,0,1);q.x[i]=L,q.y[i]=R,q.ahead[i]=F,q.alpha[i]=G*G*(3-2*G)*P*J*J}return n},ie=(e,t)=>{let n=re(e,t),r=e.connectionDistance,i=Math.max(1,Math.ceil(V.width/r)+2),o=new Map;for(let e=0;e<n;e++){if(q.alpha[e]<.02)continue;let t=(Math.floor(q.y[e]/r)+1)*i+Math.floor(q.x[e]/r)+1,n=o.get(t);n?n.push(e):o.set(t,[e])}let s=0,c=r*r;for(let[e,t]of o)for(let n of[0,1,i-1,i,i+1]){let i=n===0?t:o.get(e+n);if(i)for(let e=0;e<t.length;e++){let o=t[e];for(let t=n===0?e+1:0;t<i.length;t++){let e=i[t],n=q.x[o]-q.x[e],l=q.y[o]-q.y[e],u=n*n+l*l;if(u>c)continue;let d=y(1-Math.abs(q.ahead[o]-q.ahead[e])/18,0,1);if(d<=0)continue;if(s>=a)return s;let f=1-Math.sqrt(u)/r,p=s*8;P[p]=q.x[o],P[p+1]=q.y[o],P[p+2]=q.x[e],P[p+3]=q.y[e],P[p+4]=(K.colors[o*3]+K.colors[e*3])/2,P[p+5]=(K.colors[o*3+1]+K.colors[e*3+1])/2,P[p+6]=(K.colors[o*3+2]+K.colors[e*3+2])/2,P[p+7]=f*f*d*.7*Math.min(q.alpha[o],q.alpha[e]),s++}}}return s},Z=()=>{let e=r.current;ee(e);let i=te(e),[a,s,c]=ne();if(t.viewport(0,0,n.width,n.height),t.clearColor(0,0,0,0),t.clear(t.COLOR_BUFFER_BIT),t.enable(t.BLEND),t.blendFunc(t.ONE,t.ONE_MINUS_SRC_ALPHA),e.connections){let n=ie(e,i);n&&(t.useProgram(E.program),t.bindVertexArray(F),t.bindBuffer(t.ARRAY_BUFFER,N),t.bufferSubData(t.ARRAY_BUFFER,0,P.subarray(0,n*8)),t.uniform2f(E.uniforms.uView,V.width,V.height),t.uniform1f(E.uniforms.uRatio,V.ratio),t.uniform1f(E.uniforms.uWidth,1),t.uniform1f(E.uniforms.uOpacity,e.opacity),t.drawArraysInstanced(t.TRIANGLE_STRIP,0,4,n))}let l=T.uniforms,u=0;for(let e=W.length-1;e>=0&&u<o;e--)G.set([W[e].x,W[e].y,W[e].age/f,1],u*4),u++;t.useProgram(T.program),t.bindVertexArray(j),t.uniformMatrix3fv(l.uRotation,!1,i),t.uniform3f(l.uOffset,a,s,c),t.uniform1f(l.uSpread,e.spread),t.uniform1f(l.uTime,U.clock),t.uniform1f(l.uCamera,e.camera),t.uniform1f(l.uAspect,V.width/V.height),t.uniform2f(l.uView,V.width,V.height),t.uniform1f(l.uRatio,V.ratio),t.uniform1f(l.uSize,e.size),t.uniform1f(l.uRandomness,e.randomness),t.uniform1f(l.uBlur,e.depthOfField*14),t.uniform1f(l.uFocus,e.camera+14),t.uniform1f(l.uGlow,e.lightMode?e.glow*.3:e.glow),t.uniform1f(l.uTwinkle,e.twinkle),t.uniform1i(l.uShape,e.shape),t.uniform1i(l.uDrift,e.drift),t.uniform1f(l.uTravel,U.travel),t.uniform4f(l.uPointer,H.sx,H.sy,H.active,e.hoverRadius),t.uniform1i(l.uEffect,e.hoverEffect),t.uniform1f(l.uStrength,e.hoverFactor),t.uniform4fv(l.uBursts,G),t.uniform1i(l.uBurstCount,u),t.uniform1f(l.uReveal,U.reveal),t.uniform1f(l.uSoft,e.soft?.2:0),t.uniform1f(l.uShimmer,+!e.lightMode),t.uniform1f(l.uOpacity,e.opacity),t.drawArraysInstanced(t.TRIANGLE_STRIP,0,4,K.count),t.bindVertexArray(null)},ae=e=>{if(J=0,!X||document.hidden)return;let t=r.current,n=Y?y((e-Y)/1e3,5e-4,.05):1/60;if(Y=e,t.paused){U.reveal=1,Z(),Y=0;return}let i=+!L,a=n*t.speed*i;U.clock+=a,t.rotate&&(U.spin+=a*.6),U.travel+=n*t.driftSpeed*i*(t.drift===3?6:.9);let o=t.mouse&&H.inside&&!L,s=1-Math.exp(-n/.35),c=o&&t.hoverEffect===0?t.hoverFactor:0;U.offsetX+=(-H.nx*c-U.offsetX)*s,U.offsetY+=(-H.ny*c-U.offsetY)*s,H.sx+=(H.x-H.sx)*(1-Math.exp(-n/.06)),H.sy+=(H.y-H.sy)*(1-Math.exp(-n/.06)),H.active+=(+!!o-H.active)*(1-Math.exp(-n/.2));for(let e=W.length-1;e>=0;e--)W[e].age+=n,W[e].age>=f&&W.splice(e,1);!t.intro||L?U.reveal=1:U.reveal<1&&(U.reveal=Math.min(1,U.reveal+n/d)),Z(),J=requestAnimationFrame(ae)},Q=()=>{!J&&X&&!document.hidden&&(J=requestAnimationFrame(ae))},oe=()=>{let t=r.current,i=Math.max(1,e.clientWidth),a=Math.max(1,e.clientHeight),o=Math.min(t.dpr||window.devicePixelRatio||1,2);V.width=i,V.height=a,n.width=Math.max(1,Math.round(i*o)),n.height=Math.max(1,Math.round(a*o)),V.ratio=n.width/i,Z(),Q()},se=t=>{let n=e.getBoundingClientRect(),r=t.clientX-n.left,i=t.clientY-n.top,a=H.inside;H.inside=r>=0&&i>=0&&r<=n.width&&i<=n.height,H.x=r,H.y=n.height-i,H.nx=r/Math.max(1,n.width)*2-1,H.ny=-(i/Math.max(1,n.height)*2-1),H.inside&&!a&&(H.sx=H.x,H.sy=H.y)},ce=e=>{se(e),r.current.paused||Q()},le=e=>{let t=r.current;se(e),H.inside&&t.clickBurst&&!t.paused&&!L&&(W.push({x:H.x,y:H.y,age:0}),W.length>o&&W.shift(),Q())},$=e=>{e.pointerType!==`mouse`&&(H.inside=!1)},ue=()=>{H.inside=!1},de=()=>{Y=0,Q()},fe=new ResizeObserver(oe);fe.observe(e);let pe=new IntersectionObserver(e=>{X=e.some(e=>e.isIntersecting),X&&(Y=0,Q())});pe.observe(e),window.addEventListener(`pointermove`,ce,{passive:!0}),window.addEventListener(`pointerdown`,le,{passive:!0}),window.addEventListener(`pointerup`,$,{passive:!0}),window.addEventListener(`pointercancel`,$,{passive:!0}),document.documentElement.addEventListener(`pointerleave`,ue),document.addEventListener(`visibilitychange`,de),oe();let me=r.current.dpr;return b.current=()=>{let e=r.current;e.dpr===me?(J||Z(),Q()):(me=e.dpr,oe())},()=>{cancelAnimationFrame(J),b.current=null,fe.disconnect(),pe.disconnect(),window.removeEventListener(`pointermove`,ce),window.removeEventListener(`pointerdown`,le),window.removeEventListener(`pointerup`,$),window.removeEventListener(`pointercancel`,$),document.documentElement.removeEventListener(`pointerleave`,ue),document.removeEventListener(`visibilitychange`,de),t.deleteProgram(T.program),t.deleteProgram(E.program),[D,O,k,A,N].forEach(e=>t.deleteBuffer(e)),t.deleteVertexArray(j),t.deleteVertexArray(F),n.isConnected||t.getExtension(`WEBGL_lose_context`)?.loseContext()}})();return{update(e={}){r.current=T({...t,...e}),b.current&&b.current()},destroy(){E&&E(),n.remove()}}}export{E as mountParticles};