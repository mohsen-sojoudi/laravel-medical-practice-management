import Alpine from 'alpinejs';

window.Alpine = Alpine;

/**
 * Format an ISO/Gregorian date for the active UI locale.
 * Persian UI uses the Persian calendar; English UI uses Gregorian.
 * Database/API values remain Gregorian ISO dates.
 */
window.MediDeskDate = {
    format(value, locale = document.documentElement.lang || 'en', options = {}) {
        if (!value) return '';
        const date = value instanceof Date ? value : new Date(`${String(value).slice(0, 10)}T12:00:00`);
        if (Number.isNaN(date.getTime())) return String(value);
        const isPersian = locale === 'fa';
        const intlLocale = isPersian ? 'fa-IR-u-ca-persian-nu-latn' : 'en-GB-u-ca-gregory';
        const formatted = new Intl.DateTimeFormat(intlLocale, {
            year: 'numeric', month: 'long', day: 'numeric', ...options,
        }).format(date);
        return isPersian ? formatted.replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]) : formatted;
    },
    today(locale = document.documentElement.lang || 'en', options = {}) {
        const isPersian = locale === 'fa';
        return new Intl.DateTimeFormat(isPersian ? 'fa-IR-u-ca-persian' : 'en-GB-u-ca-gregory', {
            weekday: 'long', year: 'numeric', month: 'long', day: 'numeric', ...options,
        }).format(new Date());
    },
};

// Convert server-rendered Gregorian dates in lists and detail pages to the active calendar.
function localizeRenderedDates() {
    const locale = document.documentElement.lang || 'en';
    document.querySelectorAll('[data-medi-display-date]').forEach(element => {
        const value = element.getAttribute('data-medi-display-date');
        if (!value) return;
        // Use the ISO date portion to avoid timezone shifts changing the calendar day.
        const dateOnly = String(value).slice(0, 10);
        const date = new Date(`${dateOnly}T12:00:00`);
        if (Number.isNaN(date.getTime())) return;
        element.textContent = window.MediDeskDate.format(date, locale);
    });
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', localizeRenderedDates);
} else {
    localizeRenderedDates();
}


/**
 * MediDesk localized calendar/date controls.
 * Visible calendar uses the Persian calendar for fa and Gregorian for en.
 * Submitted hidden values are always Gregorian ISO strings for Laravel/database.
 */
(() => {
    const locale = () => document.documentElement.lang === 'fa' ? 'fa' : 'en';
    const isFa = () => locale() === 'fa';
    const digits = value => isFa() ? String(value).replace(/[0-9]/g, d => '۰۱۲۳۴۵۶۷۸۹'[Number(d)]) : String(value);
    const parseIso = value => {
        const m = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})/);
        return m ? new Date(Number(m[1]), Number(m[2])-1, Number(m[3]), 12) : new Date();
    };
    const iso = date => `${date.getFullYear()}-${String(date.getMonth()+1).padStart(2,'0')}-${String(date.getDate()).padStart(2,'0')}`;
    const parts = date => {
        const fmt = new Intl.DateTimeFormat(isFa() ? 'fa-IR-u-ca-persian-nu-latn' : 'en-GB-u-ca-gregory-nu-latn', {year:'numeric',month:'numeric',day:'numeric'});
        const p = Object.fromEntries(fmt.formatToParts(date).filter(x => x.type !== 'literal').map(x => [x.type, Number(x.value)]));
        return {year:p.year, month:p.month, day:p.day};
    };
    const monthName = date => new Intl.DateTimeFormat(isFa() ? 'fa-IR-u-ca-persian' : 'en-GB-u-ca-gregory', {year:'numeric',month:'long'}).format(date);
    const firstOfCalendarMonth = date => {
        let d = new Date(date.getFullYear(), date.getMonth(), date.getDate(), 12);
        const target = parts(d);
        for (let i=0; i<31; i++) {
            const prev = new Date(d); prev.setDate(prev.getDate()-1);
            const pp = parts(prev);
            if (pp.year !== target.year || pp.month !== target.month) break;
            d = prev;
        }
        return d;
    };
    const formatDate = date => new Intl.DateTimeFormat(isFa() ? 'fa-IR-u-ca-persian' : 'en-GB-u-ca-gregory', {year:'numeric',month:'long',day:'numeric'}).format(date);
    const weekStart = () => isFa() ? 6 : 1; // JS: Sunday=0; Persian week begins Saturday.
    const weekdayLabels = () => isFa() ? ['ش','ی','د','س','چ','پ','ج'] : ['M','T','W','T','F','S','S'];

    function attachPicker(input, hidden, timeInput = null) {
        if (!input || input.dataset.mediReady === '1') return;
        input.dataset.mediReady = '1';
        let selected = parseIso(hidden.value);
        const wrapper = document.createElement('div');
        wrapper.className = 'medi-calendar hidden absolute z-50 mt-2 w-72 rounded-2xl border border-slate-200 bg-white p-3 shadow-xl';
        wrapper.setAttribute('dir', isFa() ? 'rtl' : 'ltr');
        input.parentElement.classList.add('relative');
        input.insertAdjacentElement('afterend', wrapper);
        const updateVisible = () => { input.value = hidden.value ? digits(formatDate(parseIso(hidden.value))) : ''; };
        const updateHidden = () => {
            const datePart = iso(selected);
            hidden.value = timeInput ? `${datePart}T${timeInput.value || '09:00'}` : datePart;
            input.value = digits(formatDate(selected));
            hidden.dispatchEvent(new Event('change', {bubbles:true}));
        };
        function render(monthDate) {
            const first = firstOfCalendarMonth(monthDate);
            const p = parts(first);
            const offset = (first.getDay() - weekStart() + 7) % 7;
            const gridStart = new Date(first); gridStart.setDate(first.getDate()-offset);
            wrapper.innerHTML = '';
            const head = document.createElement('div'); head.className='mb-3 flex items-center justify-between gap-2';
            const prev = document.createElement('button'); prev.type='button'; prev.textContent='‹'; prev.className='rounded-lg px-3 py-1.5 text-lg hover:bg-slate-100';
            const title = document.createElement('strong'); title.className='text-sm'; title.textContent=digits(monthName(first));
            const next = document.createElement('button'); next.type='button'; next.textContent='›'; next.className='rounded-lg px-3 py-1.5 text-lg hover:bg-slate-100';
            prev.addEventListener('click',()=>{const d=new Date(first);d.setDate(d.getDate()-1);render(d);});
            next.addEventListener('click',()=>{const d=new Date(first);d.setDate(d.getDate()+35);render(d);});
            head.append(prev,title,next); wrapper.append(head);
            const grid=document.createElement('div');grid.className='grid grid-cols-7 gap-1 text-center';
            weekdayLabels().forEach(w=>{const el=document.createElement('div');el.className='py-1 text-[11px] font-bold text-slate-400';el.textContent=w;grid.append(el);});
            for(let i=0;i<42;i++){
                const d=new Date(gridStart);d.setDate(gridStart.getDate()+i);const dp=parts(d);
                const btn=document.createElement('button');btn.type='button';btn.textContent=digits(dp.day);btn.className='rounded-lg py-2 text-xs hover:bg-teal-50';
                if(dp.year!==p.year||dp.month!==p.month) btn.className+=' text-slate-300';
                if(iso(d)===iso(selected)) btn.className+=' bg-teal-600 font-bold text-white hover:bg-teal-700';
                btn.addEventListener('click',()=>{selected=d;updateHidden();wrapper.classList.add('hidden');});grid.append(btn);
            }
            wrapper.append(grid);
            const foot=document.createElement('div');foot.className='mt-3 flex justify-between border-t border-slate-100 pt-2';
            const today=document.createElement('button');today.type='button';today.className='text-xs font-bold text-teal-700';today.textContent=isFa()?'امروز':'Today';today.addEventListener('click',()=>{selected=new Date();updateHidden();wrapper.classList.add('hidden');});
            const close=document.createElement('button');close.type='button';close.className='text-xs text-slate-500';close.textContent=isFa()?'بستن':'Close';close.addEventListener('click',()=>wrapper.classList.add('hidden'));
            foot.append(today,close);wrapper.append(foot);
        }
        input.addEventListener('click',()=>{selected=hidden.value?parseIso(hidden.value):selected;render(selected);wrapper.classList.toggle('hidden');});
        input.addEventListener('keydown',e=>{if(e.key==='Enter'||e.key===' '){e.preventDefault();input.click();}if(e.key==='Escape')wrapper.classList.add('hidden');});
        if(timeInput) timeInput.addEventListener('change',updateHidden);
        updateVisible();
        document.addEventListener('click',e=>{if(!wrapper.contains(e.target)&&e.target!==input)wrapper.classList.add('hidden');});
    }
    function init() {
        document.querySelectorAll('[data-medi-date-picker]').forEach(input=>{
            if (input.closest('[data-medi-datetime]')) return;
            const parent=input.parentElement;
            const hidden=parent.querySelector('[data-medi-date-value]');
            if(hidden) attachPicker(input,hidden);
        });
        document.querySelectorAll('[data-medi-datetime]').forEach(group=>{
            attachPicker(group.querySelector('[data-medi-date-picker]'),group.querySelector('[data-medi-datetime-value]'),group.querySelector('[data-medi-time]'));
        });
    }
    if(document.readyState==='loading') document.addEventListener('DOMContentLoaded',init); else init();
})();

window.Alpine.start();
