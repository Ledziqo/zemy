window.initQrEditor = function (form, card) {
    if (!card) return;
    const names = {logo:'Venue logo', cross:'Cross', line_left:'Left line', line_right:'Right line', kicker_text:'At your service', title:'Headline', location:'Table / room label', frame:'QR code', hint:'Scan. Tap. Enjoy.', stars:'Review stars', footer:'ZemTab pill — move/resize', art:'Abstract artwork'};
    const select = form.querySelector('#qr-layer');
    const width = form.querySelector('#qr-layer-width'), height = form.querySelector('#qr-layer-height');
    const status = form.querySelector('#qr-design-status');
    const box = document.createElement('div');
    box.className = 'qr-selection no-print';
    box.innerHTML = '<button type="button" data-rotate aria-label="Rotate selected element"></button><button type="button" data-axis="x" aria-label="Resize width"></button><button type="button" data-axis="y" aria-label="Resize height"></button><button type="button" data-axis="xy" aria-label="Resize proportionally"></button>';
    card.appendChild(box);
    let selected = null, drag = null;
    const field = (key, dimension) => form.elements.namedItem('elements['+key+']['+dimension+']');
    const rotation = form.querySelector('#qr-layer-rotation');
    const state = key => Object.fromEntries(['x','y','sx','sy','r'].map(d => [d, Number(field(key,d)?.value || 0)]));
    const element = key => card.querySelector('[data-layer="'+key+'"]');
    const clamp = (v,a,b) => Math.min(b,Math.max(a,v));
    function apply(key) {
        const el = element(key), s = state(key);
        if (!el) return;
        const visible = field(key, 'visible');
        el.style.setProperty('display', visible && visible.value === '0' ? 'none' : '', 'important');
        el.style.translate = s.x+'mm '+s.y+'mm';
        el.style.scale = s.sx+' '+s.sy;
        el.style.rotate = s.r+'deg';
    }
    function outline() {
        const el = element(selected);
        box.hidden = !el;
        if (!el || !card.getBoundingClientRect().width) return;
        let r = el.getBoundingClientRect();
        const c = card.getBoundingClientRect();
        // object-fit: contain leaves unused space in the fixed logo slot.
        if (selected === 'logo' && el.naturalWidth && el.naturalHeight && !state(selected).r) {
            const {width, height} = getComputedStyle(el);
            const w = parseFloat(width), h = parseFloat(height);
            if (w && h) {
                const fit = Math.min(w / el.naturalWidth, h / el.naturalHeight);
                const visibleWidth = r.width * el.naturalWidth * fit / w;
                const visibleHeight = r.height * el.naturalHeight * fit / h;
                r = new DOMRect(r.left + (r.width - visibleWidth) / 2,
                    r.top + (r.height - visibleHeight) / 2, visibleWidth, visibleHeight);
            }
        }
        // Bounding rectangles include canvas zoom, but the outline is inside that zoom.
        const scale = c.width / card.offsetWidth;
        Object.assign(box.style, {
            left: ((r.left - c.left) / scale - card.clientLeft) + 'px',
            top: ((r.top - c.top) / scale - card.clientTop) + 'px',
            width: Math.max(28, r.width / scale) + 'px',
            height: Math.max(28, r.height / scale) + 'px',
        });
    }
    form.updateQrOutline = outline;
    function choose(key) {
        selected = element(key) ? key : null;
        select.value = selected ?? '';
        const inactive = selected === null;
        [width, height, rotation, form.querySelector('#qr-layer-reset'), form.querySelector('#qr-layer-delete'), ...form.querySelectorAll('[data-nudge]')].forEach(control => {
            control.disabled = inactive;
        });
        if (inactive) {
            width.value = height.value = rotation.value = '';
            outline();
            return;
        }
        width.value = Math.round(state(key).sx*100);
        height.value = Math.round(state(key).sy*100);
        rotation.value = Math.round(state(key).r);
        const visible = field(key, 'visible');
        const deleteButton = form.querySelector('#qr-layer-delete');
        if (visible && deleteButton) deleteButton.textContent = visible.value === '0' ? 'Show selected element' : 'Hide selected element';
        outline();
    }
    form.clearQrSelection = () => choose(null);
    form.selectQrLayer = key => { if (element(key)) choose(key); };
    form.refreshQrEditor = function() {
        Object.keys(names).forEach(apply);
        if (selected) choose(selected);
        requestAnimationFrame(outline);
    };
    function changed() {
        apply(selected); outline();
        status.textContent = 'Unsaved changes — click Save QR design.';
    }
    select.add(new Option('Select an element', ''));
    Object.entries(names).forEach(([key,label]) => {
        const option = new Option(label,key);
        select.add(option); apply(key);
    });
    choose(null);
    select.addEventListener('change',()=>choose(select.value));
    function nudge(key, direction) {
        const s = state(key), step = .25;
        if (direction === 'left') s.x -= step;
        if (direction === 'right') s.x += step;
        if (direction === 'up') s.y -= step;
        if (direction === 'down') s.y += step;
        selected = key;
        field(key,'x').value = clamp(s.x,-1000,1000).toFixed(3);
        field(key,'y').value = clamp(s.y,-1000,1000).toFixed(3);
        changed();
    }
    const nudgeStart = () => form.dispatchEvent(new CustomEvent('qr-editor-action-start'));
    const nudgeEnd = () => form.dispatchEvent(new CustomEvent('qr-editor-action-end'));
    form.querySelectorAll('[data-nudge]').forEach(button => {
        let delay, repeat, didRepeat = false, pointerId;
        function stop(event) {
            if (event?.pointerId != null && event.pointerId !== pointerId) return;
            clearTimeout(delay);
            clearInterval(repeat);
            if (pointerId != null && didRepeat) nudgeEnd();
            pointerId = undefined;
        }
        button.addEventListener('pointerdown', event => {
            const key = selected || select.value;
            if (!key || !event.isPrimary || event.button !== 0) return;
            didRepeat = false;
            pointerId = event.pointerId;
            button.setPointerCapture(pointerId);
            delay = setTimeout(() => {
                didRepeat = true;
                nudgeStart();
                const move = () => nudge(key, button.dataset.nudge);
                move();
                repeat = setInterval(move, 45);
            }, 300);
        });
        ['pointerup','pointercancel','lostpointercapture'].forEach(type => button.addEventListener(type, stop));
        window.addEventListener('blur', () => stop());
        button.addEventListener('click', event => {
            if (event.detail && didRepeat) return;
            const key = selected || select.value;
            if (!key) return;
            nudgeStart();
            nudge(key, button.dataset.nudge);
            nudgeEnd();
        });
    });
    card.addEventListener('keydown',event=>{
        if (!selected || !['ArrowLeft','ArrowRight','ArrowUp','ArrowDown'].includes(event.key)) return;
        if (event.target.matches('input,textarea,select,button,[contenteditable="true"]')) return;
        event.preventDefault();
        const step=event.shiftKey?1:.25, s=state(selected);
        if(event.key==='ArrowLeft')s.x-=step;
        if(event.key==='ArrowRight')s.x+=step;
        if(event.key==='ArrowUp')s.y-=step;
        if(event.key==='ArrowDown')s.y+=step;
        field(selected,'x').value=clamp(s.x,-1000,1000).toFixed(3);
        field(selected,'y').value=clamp(s.y,-1000,1000).toFixed(3);
        form.dispatchEvent(new CustomEvent('qr-editor-action-start'));
        changed();
        form.dispatchEvent(new CustomEvent('qr-editor-action-end'));
    });
    [width,height].forEach((input,i)=>input.addEventListener('input',()=>{
        if (!Number.isFinite(input.valueAsNumber)) return;
        field(selected,i?'sy':'sx').value=clamp(input.valueAsNumber/100,.02,20);
        changed();
    }));
    rotation.addEventListener('input',()=>{
        if (!Number.isFinite(rotation.valueAsNumber)) return;
        field(selected,'r').value=clamp(rotation.valueAsNumber,-360,360);
        changed();
    });
    form.querySelector('#qr-layer-reset').addEventListener('click',()=>{
        ['x','y','sx','sy'].forEach(d=>field(selected,d).value=d.startsWith('s')?1:0);
        field(selected,'r').value=0;
        rotation.value=0;
        form.dispatchEvent(new CustomEvent('qr-editor-change'));
        changed();choose(selected);
    });
    form.querySelector('#qr-layer-delete').addEventListener('click',()=>{
        if (!selected) return;
        const visible = field(selected, 'visible');
        if (!visible) return;
        visible.value = visible.value === '0' ? '1' : '0';
        form.dispatchEvent(new CustomEvent('qr-editor-change'));
        changed();choose(selected);
    });
    form.querySelector('#qr-design-reset').addEventListener('click',()=>{
        Object.keys(names).forEach(key=>{
            ['x','y','sx','sy','r'].forEach(d=>field(key,d).value=d.startsWith('s')?1:0);
            apply(key);
        });
        choose(selected);
        form.dispatchEvent(new CustomEvent('qr-editor-change'));
    });
    card.addEventListener('dragstart',e=>e.preventDefault());
    card.addEventListener('pointerdown',event=>{
        const handle=event.target.closest('[data-axis]'), rotate=event.target.closest('[data-rotate]');
        if (!box.contains(event.target)) {
            const target=event.target.closest('[data-layer]');
            if (!target) return;
            choose(target.dataset.layer);
        }
        const el=element(selected);
        if (!el) return;
        event.preventDefault();
        card.setPointerCapture(event.pointerId);
        const r=el.getBoundingClientRect(), c=card.getBoundingClientRect();
        // Ancestor scaling affects translation in the footer children.
        const parentScale=el.closest('.signature-footer') && el!==card.querySelector('.signature-footer')
            ? state('footer') : {sx:1,sy:1};
        const footerScale=el.closest('.signature-footer') && el!==card.querySelector('.signature-footer')
            ? Number(form.elements.namedItem('footer_size').value)/100 : 1;
        const cardWidthMm=card.classList.contains('is-landscape')?139.25:74.25;
        const current=state(selected), centerX=r.left+r.width/2,centerY=r.top+r.height/2;
        drag={axis:handle?.dataset.axis,rotate:!!rotate,startX:event.clientX,startY:event.clientY,state:current,w:r.width,h:r.height,px:c.width/cardWidthMm,parentX:parentScale.sx*footerScale,parentY:parentScale.sy*footerScale,centerX,centerY,startAngle:Math.atan2(event.clientY-centerY,event.clientX-centerX)};
        form.dispatchEvent(new CustomEvent('qr-editor-action-start'));
    });
    card.addEventListener('pointermove',event=>{
        if (!drag) return;
        const dx=event.clientX-drag.startX,dy=event.clientY-drag.startY,s=drag.state;
        if(drag.rotate){
            const angle=Math.atan2(event.clientY-drag.centerY,event.clientX-drag.centerX);
            let delta=angle-drag.startAngle;
            delta=((delta+Math.PI)%(Math.PI*2)+Math.PI*2)%(Math.PI*2)-Math.PI;
            field(selected,'r').value=clamp(s.r+delta*180/Math.PI,-360,360).toFixed(1);
            rotation.value=Math.round(Number(field(selected,'r').value));
        } else if (!drag.axis) {
            field(selected,'x').value=clamp(s.x+dx/drag.px/drag.parentX,-1000,1000).toFixed(3);
            field(selected,'y').value=clamp(s.y+dy/drag.px/drag.parentY,-1000,1000).toFixed(3);
        } else {
            if(drag.axis==='xy'){
                const relativeX=2*dx/Math.max(drag.w,1),relativeY=2*dy/Math.max(drag.h,1);
                const factor=1+(Math.abs(relativeX)>=Math.abs(relativeY)?relativeX:relativeY);
                const ratio=clamp(factor,Math.max(.02/s.sx,.02/s.sy),Math.min(20/s.sx,20/s.sy));
                field(selected,'sx').value=(s.sx*ratio).toFixed(4);
                field(selected,'sy').value=(s.sy*ratio).toFixed(4);
            } else {
                if(drag.axis.includes('x'))field(selected,'sx').value=clamp(s.sx*(1+2*dx/Math.max(drag.w,1)),.02,20).toFixed(4);
                if(drag.axis.includes('y'))field(selected,'sy').value=clamp(s.sy*(1+2*dy/Math.max(drag.h,1)),.02,20).toFixed(4);
            }
            width.value=Math.round(state(selected).sx*100);height.value=Math.round(state(selected).sy*100);
        }
        changed();
    });
    ['pointerup','pointercancel','lostpointercapture'].forEach(name=>card.addEventListener(name,()=>{
        if(!drag)return;
        drag=null;
        form.dispatchEvent(new CustomEvent('qr-editor-action-end'));
    }));
    form.addEventListener('input',event=>{if(event.target.type!=='color')requestAnimationFrame(outline)});
    form.addEventListener('load',()=>requestAnimationFrame(outline),true);
    form.addEventListener('toggle',()=>requestAnimationFrame(outline),true);
    window.addEventListener('resize',outline);
    choose(element('logo')?'logo':'title');
};
