<script setup>
import { computed } from 'vue'
import { Link, usePage } from '@inertiajs/vue3'

/**
 * Contact details and social profiles come from the SITE module.
 * Department names come from the live nav — dump specialties are not frozen.
 */
const page = usePage()
const year = new Date().getFullYear()

const settings = computed(() => page.props.site?.settings ?? {})
const socialLinks = computed(() => page.props.site?.socialLinks ?? [])
const departments = computed(() => (page.props.nav?.departments || []).slice(0, 4))

const hotline = computed(() => settings.value.hotline || '10699')
const email = computed(() => settings.value.email || 'info@amzhospitalbd.com')
</script>

<template>
  <footer class="bg-[#1e1e1e] text-white" aria-label="Footer">
    <div class="mx-auto max-w-[1280px] px-5 py-14 lg:h-[521px] lg:px-0 lg:py-[80px]">
      <div class="grid gap-10 sm:grid-cols-2 lg:grid-cols-[1.25fr_repeat(5,1fr)] lg:gap-8">
        <div>
          <div class="inline-flex bg-white px-2 py-1">
            <img class="w-[180px]" src="/assets/images/amz-logo.png" alt="AMZ Hospital Ltd." />
          </div>
          <p class="mt-5 max-w-[190px] text-[13px] leading-[1.55] text-[#f2f2f2]">
            100-Bed Multidisciplinary Tertiary Hospital · 24/7 Emergency Services &amp; Critical Care Units · Ambulance Service · Specialist Consultation · Lab Diagnostics &amp; Home Sample Collection
          </p>
        </div>

        <div class="footer-column">
          <h2>Departments</h2>
          <Link href="/departments">All departments</Link>
          <Link v-for="department in departments" :key="department.id" :href="department.url">
            {{ department.title }}
          </Link>
        </div>

        <div class="footer-column">
          <h2>Centres</h2>
          <Link href="/centers-of-excellence">All centres</Link>
          <Link href="/critical-care">Critical care</Link>
          <Link href="/health-packages">Health packages</Link>
          <Link href="/emergency">Emergency</Link>
          <Link href="/about">About AMZ</Link>
        </div>

        <div class="footer-column">
          <h2>Patients</h2>
          <Link href="/appointments/book">Book appointment</Link>
          <Link href="/find-doctor">Find a doctor</Link>
          <Link href="/services/online-report">Online report</Link>
          <Link href="/bed-charges">Bed &amp; cabin charges</Link>
          <a href="/#stories">Patient stories</a>
          <Link href="/blogs">Blogs</Link>
        </div>

        <div class="footer-column">
          <h2>About</h2>
          <Link href="/about">Our story</Link>
          <Link href="/news">News</Link>
          <Link href="/services">Our services</Link>
          <Link href="/about">Careers</Link>
        </div>

        <div class="footer-column">
          <h2>Contact</h2>
          <Link href="/emergency">24/7 emergency</Link>
          <a :href="`tel:${hotline}`">Call {{ hotline }}</a>
          <Link href="/contact">Contact us</Link>
          <Link href="/contact">Find us</Link>
          <a :href="`mailto:${email}`">Email us</a>
          <Link href="/appointments/book">Book a visit</Link>
        </div>
      </div>

      <div class="mt-10 flex flex-col gap-5 border-t border-white/15 pt-7 text-[12px] text-[#eeeeee] lg:mt-[96px] lg:flex-row lg:items-center lg:justify-between">
        <div class="flex flex-wrap items-center gap-x-6 gap-y-3">
          <span>© {{ year }} AMZ Hospital Ltd. All rights reserved.</span>
          <a class="underline underline-offset-2" href="#">Privacy policy</a>
          <a class="underline underline-offset-2" href="#">Terms of service</a>
          <a class="underline underline-offset-2" href="#">Cookies settings</a>
        </div>
        <div v-if="socialLinks.length" class="flex items-center gap-4" aria-label="Social media">
          <a
            v-for="link in socialLinks"
            :key="link.platform"
            class="social-link"
            :href="link.url"
            target="_blank"
            rel="noopener noreferrer"
            :aria-label="link.label"
          >{{ link.glyph }}</a>
        </div>
      </div>
    </div>
  </footer>
</template>
