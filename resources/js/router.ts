import { createRouter, createWebHistory } from 'vue-router'
import AdminLeadsView from '@/views/AdminLeadsView.vue'
import AuditReportView from '@/views/AuditReportView.vue'
import HomeView from '@/views/HomeView.vue'

export const router = createRouter({
  history: createWebHistory(),
  routes: [
    { path: '/', name: 'home', component: HomeView },
    { path: '/audit/:publicId', name: 'audit-report', component: AuditReportView },
    { path: '/admin/leads', name: 'admin-leads', component: AdminLeadsView },
  ],
})
