import { createContext, useContext, useEffect, useState } from 'react';

const dict = {
    en: {
        'nav.dashboard': 'Dashboard', 'nav.services': 'Services', 'nav.staff': 'Staff',
        'nav.appointments': 'Appointments', 'nav.clients': 'Clients', 'nav.calendar': 'Calendar',
        'nav.reports': 'Reports', 'nav.coupons': 'Coupons', 'nav.blocks': 'Block time',
        'nav.queue': 'Queue', 'nav.settings': 'Settings', 'nav.my-schedule': 'My schedule',
        'nav.my-appointments': 'My appointments', 'nav.book': 'Book',
        'page.dashboard': 'Admin dashboard', 'page.services': 'Services', 'page.staff': 'Staff',
        'page.appointments': 'Appointments', 'page.add-booking': 'Add a booking',
        'page.clients': 'Clients', 'page.calendar': 'Calendar', 'page.reports': 'Reports',
        'page.coupons': 'Coupons', 'page.blocks': 'Block time', 'page.queue': 'Queue',
        'page.settings': 'Business settings', 'page.new-service': 'New service', 'page.edit-service': 'Edit service',
    },
    ar: {
        'nav.dashboard': 'لوحة التحكم', 'nav.services': 'الخدمات', 'nav.staff': 'الفريق',
        'nav.appointments': 'المواعيد', 'nav.clients': 'العملاء', 'nav.calendar': 'الأسبوع',
        'nav.reports': 'التقارير', 'nav.coupons': 'الكوبونات', 'nav.blocks': 'حظر وقت',
        'nav.queue': 'الدور', 'nav.settings': 'الإعدادات', 'nav.my-schedule': 'جدولي',
        'nav.my-appointments': 'حجوزاتي', 'nav.book': 'احجز',
        'page.dashboard': 'لوحة التحكم', 'page.services': 'الخدمات', 'page.staff': 'الفريق',
        'page.appointments': 'المواعيد', 'page.add-booking': 'إضافة حجز',
        'page.clients': 'العملاء', 'page.calendar': 'الأسبوع', 'page.reports': 'التقارير',
        'page.coupons': 'الكوبونات', 'page.blocks': 'حظر وقت', 'page.queue': 'الدور',
        'page.settings': 'إعدادات النشاط', 'page.new-service': 'خدمة جديدة', 'page.edit-service': 'تعديل خدمة',
    },
};

const LangContext = createContext({ lang: 'en', t: (k) => k, toggle: () => {} });

export function LangProvider({ children }) {
    const [lang, setLang] = useState(() => localStorage.getItem('mawaed-admin-lang') || 'en');

    useEffect(() => {
        localStorage.setItem('mawaed-admin-lang', lang);
    }, [lang]);

    const t = (key) => dict[lang][key] ?? dict.en[key] ?? key;
    const toggle = () => setLang((l) => (l === 'en' ? 'ar' : 'en'));

    return <LangContext.Provider value={{ lang, t, toggle }}>{children}</LangContext.Provider>;
}

export function useLang() {
    return useContext(LangContext);
}
