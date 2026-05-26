/* Melaaura Hero — vanilla-JS port of the React design.
 * A single morphing SVG blob acts as a clip-path mask over the upcoming
 * slide's image. As it grows from a point at the cursor, it cuts a window
 * into the next slide; once it covers the stage, the slide commits.
 */
(function(){
  'use strict';

  // Catmull-Rom closed loop → cubic Bezier path.
  function catmullRomClosed(pts, tension){
    var n = pts.length;
    if(n < 3) return '';
    tension = tension == null ? 1 : tension;
    var d = 'M ' + pts[0][0].toFixed(2) + ' ' + pts[0][1].toFixed(2);
    for(var i=0;i<n;i++){
      var p0 = pts[(i-1+n)%n], p1 = pts[i], p2 = pts[(i+1)%n], p3 = pts[(i+2)%n];
      var c1x = p1[0] + (p2[0]-p0[0])/6*tension;
      var c1y = p1[1] + (p2[1]-p0[1])/6*tension;
      var c2x = p2[0] - (p3[0]-p1[0])/6*tension;
      var c2y = p2[1] - (p3[1]-p1[1])/6*tension;
      d += ' C ' + c1x.toFixed(2) + ' ' + c1y.toFixed(2) + ', '
                 + c2x.toFixed(2) + ' ' + c2y.toFixed(2) + ', '
                 + p2[0].toFixed(2) + ' ' + p2[1].toFixed(2);
    }
    return d + ' Z';
  }

  var SVG_NS  = 'http://www.w3.org/2000/svg';
  var XLINK   = 'http://www.w3.org/1999/xlink';

  function uid(prefix){ return prefix + '-' + Math.random().toString(36).slice(2,8); }

  function init(root){
    if(!root || root.__melaInited) return;
    root.__melaInited = true;

    var slides;
    try { slides = JSON.parse(root.getAttribute('data-slides') || '[]'); }
    catch(e){ slides = []; }
    if(!slides.length) return;

    var DURATION_MS = parseInt(root.getAttribute('data-duration'), 10) || 6000;

    // Wipe out any SSR scaffold (PHP renders a static first-slide fallback
    // so the section is visible without JS / in the editor preview).
    root.innerHTML = '';

    // ── Build DOM ──────────────────────────────────────────────────────────
    // Background image stack
    var bgWrap = document.createElement('div');
    slides.forEach(function(s, idx){
      var d = document.createElement('div');
      d.className = 'mela-hero__bg' + (idx===0 ? ' is-active' : '');
      d.style.backgroundImage = "url('" + s.img + "')";
      bgWrap.appendChild(d);
    });
    root.appendChild(bgWrap);

    // SVG blob layer with unique clipPath id (in case multiple instances exist)
    var clipId = uid('mela-blob');
    var svg = document.createElementNS(SVG_NS, 'svg');
    svg.setAttribute('class','mela-hero__svg');
    svg.setAttribute('preserveAspectRatio','none');
    svg.innerHTML =
      '<defs>'
       + '<clipPath id="' + clipId + '" clipPathUnits="userSpaceOnUse">'
         + '<path d=""/>'
       + '</clipPath>'
      + '</defs>'
      + '<image x="0" y="0" width="100%" height="100%" preserveAspectRatio="xMidYMid slice" clip-path="url(#' + clipId + ')"/>'
      + '<path class="mela-hero__outline" d="" fill="none" stroke="rgba(255,255,255,.55)" stroke-width="1.5"/>'
      + '<g class="mela-hero__chev">'
        + '<path d="M-18 0 H18 M9 -10 L19 0 L9 10" stroke="#fff" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round" fill="none" style="filter:drop-shadow(0 1px 4px rgba(0,0,0,.7))"/>'
      + '</g>';
    root.appendChild(svg);
    var blobPath    = svg.querySelector('clipPath path');
    var blobOutline = svg.querySelector('.mela-hero__outline');
    var revealImg   = svg.querySelector('image');
    var arrowGroup  = svg.querySelector('.mela-hero__chev');

    // Veils
    ['grad','radial','side'].forEach(function(name){
      var v = document.createElement('div');
      v.className = 'mela-hero__veil mela-hero__veil--' + name;
      root.appendChild(v);
    });

    // Foreground UI
    var fg = document.createElement('div');
    fg.className = 'mela-hero__fg';

    // Corner brackets
    var BR_SIZE = 22, BR_OFF = 60, BR_TOP = 130, BR_BOT = 80;
    function bracket(props){
      var s = document.createElement('span');
      s.className = 'mela-hero__br';
      for(var k in props) s.style[k] = props[k];
      fg.appendChild(s);
    }
    bracket({left:BR_OFF+'px', top:BR_TOP+'px', width:BR_SIZE+'px', height:'1px'});
    bracket({left:BR_OFF+'px', top:BR_TOP+'px', width:'1px', height:BR_SIZE+'px'});
    bracket({right:BR_OFF+'px', top:BR_TOP+'px', width:BR_SIZE+'px', height:'1px'});
    bracket({right:BR_OFF+'px', top:BR_TOP+'px', width:'1px', height:BR_SIZE+'px'});
    bracket({left:BR_OFF+'px', bottom:BR_BOT+'px', width:BR_SIZE+'px', height:'1px'});
    bracket({left:BR_OFF+'px', bottom:BR_BOT+'px', width:'1px', height:BR_SIZE+'px', transform:'translateY(-'+(BR_SIZE-1)+'px)'});
    bracket({right:BR_OFF+'px', bottom:BR_BOT+'px', width:BR_SIZE+'px', height:'1px'});
    bracket({right:BR_OFF+'px', bottom:BR_BOT+'px', width:'1px', height:BR_SIZE+'px', transform:'translateY(-'+(BR_SIZE-1)+'px)'});

    // Right-edge mark
    var edge = document.createElement('div');
    edge.className = 'mela-hero__edge';
    edge.textContent = root.getAttribute('data-edge') || 'Melaaura · Established Los Angeles · Est. 2014';
    fg.appendChild(edge);

    // Centre headline
    var center = document.createElement('div');
    center.className = 'mela-hero__center';
    var h1 = document.createElement('h1');
    h1.className = 'mela-hero__h1';
    center.appendChild(h1);
    fg.appendChild(center);

    // Eyebrow
    var eyebrow = document.createElement('div');
    eyebrow.className = 'mela-hero__eyebrow';
    eyebrow.innerHTML = '<div class="mela-hero__eyebrow-rule"></div><div class="mela-hero__eyebrow-text"></div>';
    var eyebrowText = eyebrow.querySelector('.mela-hero__eyebrow-text');
    fg.appendChild(eyebrow);

    // Creator card
    var card = document.createElement('a');
    card.className = 'mela-hero__card';
    card.href = root.getAttribute('data-card-href') || '#';
    card.innerHTML =
      '<span class="mela-hero__card-thumb"></span>'
      + '<div class="mela-hero__card-body">'
        + '<div class="mela-hero__card-kicker">Now showing</div>'
        + '<h3 class="mela-hero__card-title">'
          + '<span class="mela-hero__card-name"></span>'
          + '<span class="mela-hero__card-line"></span>'
          + '<span class="mela-hero__card-arrow">'
            + '<svg width="18" height="18" viewBox="0 0 18 18" fill="none"><path d="M4 9 H13 M9 5 L13 9 L9 13" stroke="currentColor" stroke-width="1.4" stroke-linecap="round" stroke-linejoin="round"/></svg>'
          + '</span>'
        + '</h3>'
      + '</div>';
    var cardThumb = card.querySelector('.mela-hero__card-thumb');
    var cardName  = card.querySelector('.mela-hero__card-name');
    var cardLine  = card.querySelector('.mela-hero__card-line');
    var cardArrow = card.querySelector('.mela-hero__card-arrow');
    fg.appendChild(card);

    // Ticker
    var ticker = document.createElement('div');
    ticker.className = 'mela-hero__ticker';
    var tickEls = slides.map(function(_, idx){
      var btn = document.createElement('button');
      btn.className = 'mela-hero__tick' + (idx===0 ? ' is-active' : '');
      btn.type = 'button';
      btn.setAttribute('aria-label', 'Slide ' + (idx+1));
      btn.innerHTML =
        '<span class="mela-hero__tick-bar"><span class="mela-hero__tick-fill"></span></span>'
        + '<span class="mela-hero__tick-num">' + String(idx+1).padStart(2,'0') + '</span>';
      btn.addEventListener('click', function(e){ e.stopPropagation(); goTo(idx); });
      ticker.appendChild(btn);
      return btn;
    });
    fg.appendChild(ticker);

    // Bottom centre bar
    var foot = document.createElement('div');
    foot.className = 'mela-hero__foot';
    var footSpan = document.createElement('span');
    footSpan.textContent = root.getAttribute('data-foot') || 'Los Angeles · 72°F · Clear  —  Scroll to enter';
    foot.appendChild(footSpan);
    fg.appendChild(foot);

    root.appendChild(fg);

    // ── State + refs ───────────────────────────────────────────────────────
    var i = 0;
    var hovering = false, onCard = false;
    var cursor = { x: 0, y: 0 };
    var ringPos = { x: 0, y: 0 };
    var ringVel = { x: 0, y: 0 };
    var stage = { w: 0, h: 0 };
    var onCardAnim = 0;
    var dir = 1, prevDir = 1;
    var startTime = null;
    var advanceLock = false;
    var revealHref = null;

    function setRevealHref(url){
      if(url === revealHref) return;
      revealHref = url;
      revealImg.setAttribute('href', url);
      revealImg.setAttributeNS(XLINK, 'xlink:href', url);
    }

    // ── Per-slide UI render ────────────────────────────────────────────────
    function renderSlideUI(){
      var s = slides[i];

      // Background visibility
      var bgs = bgWrap.children;
      for(var b=0; b<bgs.length; b++){
        bgs[b].classList.toggle('is-active', b === i);
      }

      // Eyebrow
      eyebrowText.textContent =
        String(i+1).padStart(2,'0') + ' / ' + String(slides.length).padStart(2,'0')
        + '   ·   ' + (s.eyebrow || '');

      // Headline — word wipe per word
      h1.innerHTML = '';
      (s.words || []).forEach(function(w, wi){
        var wrap = document.createElement('span');
        wrap.className = 'mela-hero__word';
        var inner = document.createElement('span');
        inner.textContent = w;
        wrap.appendChild(inner);
        h1.appendChild(wrap);
        wipeIn(inner, wi * 180);
      });

      // Creator card
      cardThumb.style.backgroundImage = "url('" + (s.thumb || s.img) + "')";
      cardName.textContent = (s.creator && s.creator.name) || '';
      cardLine.innerHTML = '';
      var line = (s.creator && s.creator.line) || '';
      var wrds = line.split(/\s+/);
      wrds.forEach(function(w, wi){
        var outer = document.createElement('span');
        var inner = document.createElement('span');
        inner.textContent = w;
        outer.appendChild(inner);
        cardLine.appendChild(outer);
        rise(inner, 300 + wi*45, 600);
      });
      rise(cardArrow, 1100, 600);

      // Tick states + fill
      tickEls.forEach(function(el, idx){
        el.classList.toggle('is-active', idx === i);
        var fill = el.querySelector('.mela-hero__tick-fill');
        if(idx < i)       fill.style.transform = 'scaleX(1)';
        else if(idx > i)  fill.style.transform = 'scaleX(0)';
        else              fill.style.transform = 'scaleX(0)'; // active animated in rAF
      });
    }

    // Generic rise / wipe animations (no library, no CSS keyframes — keep
    // them rAF-driven so timing matches the React original 1:1).
    function rise(el, delay, dur){
      if(!el) return;
      var started=false, start=0, raf;
      function step(now){
        if(!started){ el.style.opacity='0'; el.style.transform='translateY(110%)'; started=true; start=now; raf=requestAnimationFrame(step); return; }
        var t = (now - start - delay) / dur;
        if(t < 0){ raf=requestAnimationFrame(step); return; }
        if(t > 1) t = 1;
        var e = 1 - Math.pow(1-t, 3);
        el.style.opacity = String(e);
        el.style.transform = 'translateY(' + (1-e)*110 + '%)';
        if(t < 1) raf=requestAnimationFrame(step);
      }
      raf=requestAnimationFrame(step);
    }
    function wipeIn(el, delay){
      var started=false, start=0, raf, DUR=900;
      function step(now){
        if(!started){ el.style.transform='translateY(100%)'; started=true; start=now; raf=requestAnimationFrame(step); return; }
        var t = (now - start - delay) / DUR;
        if(t < 0){ raf=requestAnimationFrame(step); return; }
        if(t > 1) t = 1;
        var e = 1 - Math.pow(1-t, 3);
        el.style.transform = 'translateY(' + (1-e)*100 + '%)';
        if(t < 1) raf=requestAnimationFrame(step);
      }
      raf=requestAnimationFrame(step);
    }

    function goTo(idx){
      i = ((idx % slides.length) + slides.length) % slides.length;
      startTime = null;
      advanceLock = false;
      revealHref = null;
      setRevealHref(slides[(i + dir + slides.length) % slides.length].img);
      renderSlideUI();
    }

    // ── Stage sizing ───────────────────────────────────────────────────────
    function measure(){
      var r = root.getBoundingClientRect();
      stage.w = r.width; stage.h = r.height;
      if(!ringPos.x){
        ringPos.x = r.width * 0.62;
        ringPos.y = r.height * 0.52;
        cursor.x  = ringPos.x;
        cursor.y  = ringPos.y;
      }
    }
    measure();
    if('ResizeObserver' in window){
      new ResizeObserver(measure).observe(root);
    } else {
      window.addEventListener('resize', measure);
    }

    // ── Mouse tracking + hover state ───────────────────────────────────────
    document.addEventListener('mousemove', function(e){
      var r = root.getBoundingClientRect();
      var inside = e.clientX >= r.left && e.clientX <= r.right
                && e.clientY >= r.top  && e.clientY <= r.bottom;
      if(inside !== hovering){
        hovering = inside;
        root.classList.toggle('is-hovering', hovering);
      }
      if(inside){
        cursor.x = e.clientX - r.left;
        cursor.y = e.clientY - r.top;
      }
    });
    root.addEventListener('mouseleave', function(){
      hovering = false;
      root.classList.remove('is-hovering');
    });

    card.addEventListener('mouseenter', function(){ onCard = true; root.classList.add('is-on-card'); });
    card.addEventListener('mouseleave', function(){ onCard = false; root.classList.remove('is-on-card'); });
    card.addEventListener('click',      function(e){ e.stopPropagation(); });

    // Stage click → commit slide in current direction
    root.addEventListener('click', function(){ goTo(i + dir); });

    // ── Main rAF loop ──────────────────────────────────────────────────────
    var POINTS = 13, STIFFNESS = 0.18, DAMPING = 0.74;

    function frame(now){
      if(startTime == null) startTime = now;
      var t = Math.min(1, (now - startTime) / DURATION_MS);

      // Spring follow with overshoot
      var fx = (cursor.x - ringPos.x) * STIFFNESS;
      var fy = (cursor.y - ringPos.y) * STIFFNESS;
      ringVel.x = (ringVel.x + fx) * DAMPING;
      ringVel.y = (ringVel.y + fy) * DAMPING;
      ringPos.x += ringVel.x;
      ringPos.y += ringVel.y;
      var speed = Math.hypot(ringVel.x, ringVel.y);

      // Smooth "on card" shrink toward target
      var targetCard = onCard ? 1 : 0;
      onCardAnim += (targetCard - onCardAnim) * 0.18;

      var w = stage.w, h = stage.h;
      if(w && h){
        var cx = ringPos.x, cy = ringPos.y;
        var dxNorm = (cx - w/2) / (w/2);
        dir = dxNorm < 0 ? -1 : 1;

        if(dir !== prevDir){
          var targetIdx = (i + dir + slides.length) % slides.length;
          setRevealHref(slides[targetIdx].img);
          prevDir = dir;
        }

        var farCorner = Math.max(
          Math.hypot(cx,     cy),
          Math.hypot(w-cx,   cy),
          Math.hypot(cx,     h-cy),
          Math.hypot(w-cx,   h-cy)
        );
        var maxR = farCorner + 60;
        var BREAK = 6/7, HOLD = 0.20;

        var timerR, inSnap = false;
        if(t < BREAK){
          timerR = (HOLD * maxR) * (t / BREAK);
        } else {
          var u = (t - BREAK) / (1 - BREAK);
          timerR = HOLD * maxR + (1 - HOLD) * maxR * (u * u);
          inSnap = true;
        }

        var adx = Math.abs(dxNorm);
        var positionFactor;
        if(inSnap){
          positionFactor = 1;
        } else {
          var uu = Math.max(0, Math.min(1, adx / 0.18));
          positionFactor = uu * uu * (3 - 2 * uu);
        }
        var radius = timerR * positionFactor * (1 - onCardAnim);

        var speedKick    = Math.min(0.18, speed * 0.012);
        var wobAmp       = radius * (0.12 + speedKick);
        var velAngle     = Math.atan2(ringVel.y, ringVel.x);
        var dragStrength = Math.min(0.18, speed * 0.012) * radius;

        var tAnim = now / 1000;
        var pts = [];
        for(var k=0; k<POINTS; k++){
          var a = (k / POINTS) * Math.PI * 2;
          var wob = Math.sin(tAnim*0.55 + k*1.3) * wobAmp
                  + Math.sin(tAnim*0.90 + k*0.7) * wobAmp * 0.50
                  + Math.cos(tAnim*0.75 + k*1.9) * wobAmp * 0.30;
          var align = Math.cos(a - velAngle);
          var softened = (align < 0 ? -1 : 1) * align * align;
          var drag = softened * dragStrength;
          var r = radius + wob + drag;
          pts.push([cx + Math.cos(a)*r, cy + Math.sin(a)*r]);
        }
        var d = catmullRomClosed(pts, 1);
        if(blobPath)    blobPath.setAttribute('d', d);
        if(blobOutline) blobOutline.setAttribute('d', d);

        if(arrowGroup){
          var timerFade = t < BREAK ? 1 : Math.max(0, 1 - (t - BREAK) / (1 - BREAK) * 3);
          var fade = timerFade * (1 - onCardAnim);
          arrowGroup.setAttribute('transform','translate(' + cx + ' ' + cy + ') scale(' + dir + ' 1)');
          arrowGroup.style.opacity = fade;
        }
      }

      // Animate active ticker fill
      var activeFill = tickEls[i] && tickEls[i].querySelector('.mela-hero__tick-fill');
      if(activeFill) activeFill.style.transform = 'scaleX(' + t + ')';

      if(t >= 1 && !advanceLock){
        advanceLock = true;
        goTo(i + dir);
      }

      requestAnimationFrame(frame);
    }

    // First render + start
    setRevealHref(slides[(0 + dir + slides.length) % slides.length].img);
    renderSlideUI();
    requestAnimationFrame(frame);
  }

  function bootAll(){
    document.querySelectorAll('.mela-hero').forEach(init);
  }

  if(document.readyState === 'loading'){
    document.addEventListener('DOMContentLoaded', bootAll);
  } else {
    bootAll();
  }
  // Re-scan if Elementor re-renders the section in editor preview
  document.addEventListener('elementor/frontend/init', bootAll);
})();
