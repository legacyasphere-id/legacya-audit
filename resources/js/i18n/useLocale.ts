import { computed, ref } from 'vue'
import type { Locale } from '@/types/audit'

const STORAGE_KEY = 'legacya_audit_locale'

function readInitialLocale(): Locale {
  try {
    const saved = window.localStorage.getItem(STORAGE_KEY)
    if (saved === 'en' || saved === 'id') return saved
  } catch {
    // Ignore storage issues in restricted environments
  }
  return 'id'
}

const currentLocale = ref<Locale>(typeof window !== 'undefined' ? readInitialLocale() : 'id')

const DICT = {
  id: {
    eyebrow: 'LEGACYA SPHERE · AUDIT AI & WEB GRATIS',
    heroTitleLine1: 'Cek apakah website Anda',
    heroTitleAccent: 'mudah ditemukan AI & cepat di HP.',
    heroSub:
      'Audit otomatis 14 sinyal SEO teknis, kecepatan mobile, kesiapan sitasi ChatGPT/Perplexity, dan jalur konversi WhatsApp dalam 30 detik.',
    navNewAudit: 'Audit Baru',
    navAdmin: 'Admin Leads',
    formTitle: 'Mulai Audit Gratis',
    brandLabel: 'Nama Brand / Bisnis *',
    brandPlaceholder: 'mis. Klinik Senyum Sehat',
    categoryLabel: 'Kategori Industri *',
    urlLabel: 'Alamat Website *',
    urlPlaceholder: 'contoh: kliniksenyum.co.id',
    submitBtn: 'Jalankan Audit Sekarang',
    submittingBtn: 'Memindai Website...',
    categories: {
      fnb: 'F&B / Restoran',
      clinic: 'Klinik & Kesehatan',
      retail: 'Brand Retail / D2C',
      b2b: 'Jasa B2B / Korporat',
      other: 'Lainnya',
    },
    pillars: {
      mobile_perf: 'Mobile & Kecepatan',
      seo: 'SEO Teknis',
      geo_ai: 'Visibilitas AI (GEO)',
      conversion: 'Kesiapan Konversi',
    },
    teaserTitle: 'Ringkasan Skor Kesiapan',
    previewGapLabel: 'Temuan Prioritas #1 (Terbuka)',
    lockedNotice: 'temuan teknis detail & rekomendasi perbaikan dikunci.',
    unlockBtn: 'Buka Laporan Lengkap & Unduh PDF',
    pollingLabel: 'Sedang memeriksa HTML, robots.txt, llms.txt, dan struktur schema...',
    failedTitle: 'Audit Tidak Dapat Diselesaikan',
    retryBtn: 'Coba URL Lain',
    emptyChecks: 'Tidak ada item pemeriksaan pada filter ini.',
    modalTitle: 'Buka Laporan Lengkap & Checklist Teknis',
    modalSub: 'Masukkan WhatsApp atau email bisnis Anda untuk membuka seluruh 14 hasil pemeriksaan dan mengunduh PDF.',
    nameLabel: 'Nama Lengkap *',
    companyLabel: 'Perusahaan / Brand (Opsional)',
    waLabel: 'Nomor WhatsApp',
    emailLabel: 'Email Bisnis',
    contactHint: 'Isi minimal salah satu: WhatsApp (+62/08...) atau Email.',
    unlockSubmit: 'Buka Laporan Sekarang',
    unlockingSubmit: 'Membuka Laporan...',
    cancelBtn: 'Batal',
    downloadPdf: 'Unduh Laporan PDF',
    sprintCta: 'Diskusi Fix Sprint via WhatsApp',
    fullChecklistTitle: 'Checklist Diagnostik Lengkap (14 Pemeriksaan)',
    priorityGapsTitle: '3 Celah Prioritas yang Menurunkan Konversi',
    filterAll: 'Semua',
    adminTitle: 'Pipeline Leads Audit',
    adminLoginTitle: 'Masuk Admin Studio',
    emailInput: 'Email Admin',
    passwordInput: 'Kata Sandi',
    loginBtn: 'Masuk',
    logoutBtn: 'Keluar',
    emptyLeads: 'Belum ada lead yang membuka laporan audit.',
    loadMoreBtn: 'Muat Berikutnya',
  },
  en: {
    eyebrow: 'LEGACYA SPHERE · FREE AI & WEB AUDIT',
    heroTitleLine1: 'Check if your website is',
    heroTitleAccent: 'cited by AI & fast on mobile.',
    heroSub:
      'Automated 30-second diagnostic across 14 technical SEO, mobile speed, ChatGPT/Perplexity citation schema, and WhatsApp conversion signals.',
    navNewAudit: 'New Audit',
    navAdmin: 'Admin Leads',
    formTitle: 'Run Free Diagnostic',
    brandLabel: 'Brand / Business Name *',
    brandPlaceholder: 'e.g. BrightPath Dental Clinic',
    categoryLabel: 'Industry Category *',
    urlLabel: 'Website URL *',
    urlPlaceholder: 'e.g. brightpathclinic.com',
    submitBtn: 'Run Free Audit',
    submittingBtn: 'Scanning Website...',
    categories: {
      fnb: 'F&B / Hospitality',
      clinic: 'Clinic & Healthcare',
      retail: 'Retail / D2C Brand',
      b2b: 'B2B / Services',
      other: 'Other',
    },
    pillars: {
      mobile_perf: 'Mobile & Speed',
      seo: 'Technical SEO',
      geo_ai: 'AI Visibility (GEO)',
      conversion: 'Conversion Path',
    },
    teaserTitle: 'Readiness Score Preview',
    previewGapLabel: 'Top Priority Gap #1 (Unlocked)',
    lockedNotice: 'detailed technical checks & sprint fixes are locked.',
    unlockBtn: 'Unlock Full Report & PDF',
    pollingLabel: 'Inspecting HTML, robots.txt, llms.txt, and JSON-LD entity schema...',
    failedTitle: 'Audit Could Not Complete',
    retryBtn: 'Try Another URL',
    emptyChecks: 'No diagnostic items match the selected filter.',
    modalTitle: 'Unlock Full Report & Technical Checklist',
    modalSub: 'Enter your WhatsApp number or work email to unlock all 14 diagnostic checks and download the PDF brief.',
    nameLabel: 'Your Name *',
    companyLabel: 'Company / Brand (Optional)',
    waLabel: 'WhatsApp Number',
    emailLabel: 'Work Email',
    contactHint: 'Provide at least one: WhatsApp (+62/08...) or Email.',
    unlockSubmit: 'Unlock Full Report',
    unlockingSubmit: 'Unlocking Report...',
    cancelBtn: 'Cancel',
    downloadPdf: 'Download PDF Report',
    sprintCta: 'Discuss a Fix Sprint on WhatsApp',
    fullChecklistTitle: 'Full Diagnostic Checklist (14 Checks)',
    priorityGapsTitle: 'Top 3 Revenue & Visibility Gaps',
    filterAll: 'All',
    adminTitle: 'Audit Leads Pipeline',
    adminLoginTitle: 'Studio Admin Sign In',
    emailInput: 'Admin Email',
    passwordInput: 'Password',
    loginBtn: 'Sign In',
    logoutBtn: 'Sign Out',
    emptyLeads: 'No leads have unlocked an audit report yet.',
    loadMoreBtn: 'Load More',
  },
} as const

export function useLocale() {
  function setLocale(next: Locale) {
    currentLocale.value = next
    try {
      window.localStorage.setItem(STORAGE_KEY, next)
    } catch {
      // Ignore storage failures
    }
  }

  function toggleLocale() {
    setLocale(currentLocale.value === 'id' ? 'en' : 'id')
  }

  const t = computed(() => DICT[currentLocale.value])

  return {
    locale: currentLocale,
    setLocale,
    toggleLocale,
    t,
  }
}
