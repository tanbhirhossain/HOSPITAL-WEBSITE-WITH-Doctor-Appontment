<script setup>
import { Head, Link, useForm, usePage } from '@inertiajs/vue3'
import { computed, nextTick, onMounted, ref, watch } from 'vue'
import UiIcon from '../Components/UiIcon.vue'
import FrontendLayout from '../Layouts/FrontendLayout.vue'
import { usePageCopy } from '../Composables/usePageCopy'

/**
 * Home sample collection.
 *
 * Two states in one page: the request form, and — once the server has
 * stored it — a success panel carrying the reference number. The success
 * panel is driven by a flash prop, so refreshing cannot resubmit the form.
 *
 * All motion is gated on `prefers-reduced-motion`: the page is fully usable
 * with animation switched off, and the decorative layers are aria-hidden.
 */
const props = defineProps({
  copy: { type: Object, default: () => ({}) },
  contact: { type: Object, default: () => ({}) },
  options: { type: Object, default: () => ({}) },
})

const page = usePage()
const { section } = usePageCopy(() => props.copy)

const hero = computed(() => section('hero', {
  badge: 'Sample at Home',
  title: 'Home Sample Collections',
  subtitle: 'A trained phlebotomist comes to your door, so you do not have to travel for a blood test.',
}))

const how = computed(() => section('how', {
  badge: 'How it works',
  title: 'Four Steps, One Visit',
  items: [
    { number: '1', title: 'Send the request', body: 'Fill in the form below. It takes under a minute.' },
    { number: '2', title: 'We call to confirm', body: 'The front desk confirms your window and the tests you need.' },
    { number: '3', title: 'We come to you', body: 'A phlebotomist arrives in the agreed window with sealed, sterile kits.' },
    { number: '4', title: 'Reports, same day', body: 'Most routine results are ready the same day, reviewed by a doctor.' },
  ],
}))

const why = computed(() => section('why', {
  badge: 'Why choose us',
  title: 'Why Choose AMZ?',
  items: [
    { title: 'Hospital-run, not an agency', icon: 'shield-check' },
    { title: 'Trained, ID-carrying phlebotomists', icon: 'user-check' },
    { title: 'Single-use, sealed collection kits', icon: 'lock' },
    { title: 'Samples run in our own laboratory', icon: 'flask' },
    { title: 'Doctor-reviewed reports', icon: 'file-check' },
    { title: 'Same-day results for routine tests', icon: 'clock' },
  ],
}))

const hotline = computed(() => props.contact?.hotline || '10699')

/* ------------------------------------------------------------------ */
/* Success state                                                       */
/* ------------------------------------------------------------------ */
const flash = computed(() => page.props.flash?.home_collection_request ?? null)
const success = ref(flash.value)
watch(flash, (value) => { if (value) success.value = value })

const successEl = ref(null)

watch(success, async (value) => {
  if (!value) return
  await nextTick()
  successEl.value?.scrollIntoView({ behavior: 'smooth', block: 'center' })
})

function requestAnother() {
  success.value = null
  form.reset()
}

/* ------------------------------------------------------------------ */
/* Form                                                                */
/* ------------------------------------------------------------------ */
const form = useForm({
  name: '',
  phone: '',
  email: '',
  age: '',
  gender: '',
  address: '',
  area: '',
  preferred_date: '',
  preferred_slot: '',
  test_type: '',
  notes: '',
  consent: false,
})

const slots = computed(() => props.options?.slots ?? [])
const testTypes = computed(() => props.options?.testTypes ?? [])
const minDate = computed(() => props.options?.minDate ?? '')
const maxDate = computed(() => props.options?.maxDate ?? '')

// Default to the earliest morning window: fasting samples need it.
onMounted(() => {
  if (!form.preferred_slot && slots.value.length) form.preferred_slot = slots.value[0].value
})

const step = ref(1)
const touched = ref({ phone: false })

const phoneLooksValid = computed(() => /^01[3-9][0-9]{8}$/.test(form.phone || ''))

const stepOneValid = computed(() =>
  form.name.trim().length >= 3 && phoneLooksValid.value && form.address.trim().length >= 10,
)

const step1Touched = ref(false)

function goStep(n) {
  if (n === 2 && !stepOneValid.value) {
    // Reveal the inline hints rather than a modal: the patient is looking
    // at the field that needs fixing.
    step1Touched.value = true
    touched.value.phone = true
    return
  }
  step.value = n
}

function submit() {
  form.post('/blood/home-collections', {
    preserveScroll: true,
    onSuccess: () => { step.value = 1 },
    onError: () => {
      // Send the patient back to whichever step holds the bad field.
      const errs = Object.keys(form.errors)
      step.value = errs.some((k) => ['name', 'phone', 'address'].includes(k)) ? 1 : 2
    },
  })
}

/* ------------------------------------------------------------------ */
/* Presentation helpers                                                */
/* ------------------------------------------------------------------ */
const nameError = computed(() =>
  form.errors.name || (step1Touched.value && form.name.trim().length < 3 ? 'Please tell us your name.' : ''),
)
const phoneError = computed(() =>
  form.errors.phone ||
  (step1Touched.value && !phoneLooksValid.value
    ? 'Enter an 11-digit Bangladeshi mobile number, for example 01712345678.'
    : ''),
)
const addressError = computed(() =>
  form.errors.address ||
  (step1Touched.value && form.address.trim().length < 10
    ? 'Please give the address the phlebotomist should come to — house, road and area.'
    : ''),
)

const fieldClass = (key) => [
  'hc-field',
  form.errors[key] ? 'is-invalid' : '',
]

const today = computed(() =>
  new Date().toLocaleDateString('en-GB', { weekday: 'long', day: 'numeric', month: 'long' }),
)
</script>

<template>
  <Head title="Home Sample Collection | AMZ Hospital" />

  <FrontendLayout>
    <div class="hc-page">
      <!-- decorative layers, hidden from assistive tech -->
      <div class="hc-aurora" aria-hidden="true">
        <span class="hc-blob hc-blob--1" />
        <span class="hc-blob hc-blob--2" />
        <span class="hc-blob hc-blob--3" />
      </div>
      <div class="hc-grid-lines" aria-hidden="true" />

      <!-- Breadcrumb -->
      <nav class="hc-container hc-breadcrumb" aria-label="Breadcrumb">
        <Link href="/" class="hover:text-neutral-950">Home</Link>
        <UiIcon name="chevron-right" class="size-3" />
        <span class="font-medium text-neutral-950">Home Sample Collection</span>
      </nav>

      <!-- ============================ Hero ============================ -->
      <header class="hc-container hc-hero">
        <p class="hc-eyebrow hc-anim-up" style="--d: 0ms">{{ hero.badge }}</p>
        <h1 class="hc-hero-title hc-anim-up" style="--d: 90ms">
          {{ hero.title }}
        </h1>
        <p class="hc-hero-sub hc-anim-up" style="--d: 180ms">{{ hero.subtitle }}</p>

        <div class="hc-hero-chips hc-anim-up" style="--d: 260ms">
          <span class="hc-chip"><span class="hc-chip-dot" /> Same-day reports</span>
          <span class="hc-chip"><span class="hc-chip-dot" /> Trained phlebotomists</span>
          <span class="hc-chip"><span class="hc-chip-dot" /> Call {{ hotline }} to book</span>
        </div>
      </header>

      <!-- ======================= Success panel ======================== -->
      <Transition name="hc-swap">
        <section v-if="success" ref="successEl" class="hc-container hc-success" aria-live="polite">
          <div class="hc-success-card">
            <div class="hc-tick" aria-hidden="true">
              <svg viewBox="0 0 52 52">
                <circle class="hc-tick-circle" cx="26" cy="26" r="23" fill="none" />
                <path class="hc-tick-check" fill="none" d="M15 27.5l7.2 7.2L37 20.5" />
              </svg>
            </div>

            <p class="hc-success-eyebrow">Request received</p>
            <h2 class="hc-success-title">Thank you, {{ success.name }}</h2>
            <p class="hc-success-lead">
              Our front desk will call <strong>{{ success.phone }}</strong> to confirm your visit.
              A phlebotomist is not dispatched until you have spoken to us.
            </p>

            <dl class="hc-receipt">
              <div class="hc-receipt-row">
                <dt>Reference</dt>
                <dd><span class="hc-mono">{{ success.reference }}</span></dd>
              </div>
              <div class="hc-receipt-row">
                <dt>Preferred day</dt>
                <dd>{{ success.date }}</dd>
              </div>
              <div class="hc-receipt-row">
                <dt>Window</dt>
                <dd>{{ success.slot }}</dd>
              </div>
            </dl>

            <p class="hc-success-note">
              Keep the reference. Quote it when you call, or when the phlebotomist arrives.
            </p>

            <div class="hc-success-actions">
              <button type="button" class="hc-btn hc-btn--ghost" @click="requestAnother">
                Request another visit
              </button>
              <a :href="`tel:${hotline}`" class="hc-btn hc-btn--primary">
                <UiIcon name="phone" class="size-4" />
                Call {{ hotline }}
              </a>
            </div>

            <p class="hc-confetti" aria-hidden="true">
              <span v-for="i in 14" :key="i" :style="`--i: ${i}`" />
            </p>
          </div>
        </section>
      </Transition>

      <!-- ============================= Form ============================ -->
      <section v-if="!success" class="hc-container hc-main">
        <div class="hc-form-card hc-anim-up" style="--d: 340ms">
          <!-- progress -->
          <div class="hc-steps" role="tablist" aria-label="Request progress">
            <button
              type="button"
              class="hc-step"
              :class="{ 'is-active': step === 1, 'is-done': step === 2 }"
              role="tab"
              :aria-selected="step === 1"
              @click="goStep(1)"
            >
              <span class="hc-step-num">1</span>
              <span class="hc-step-text">
                <span class="hc-step-label">Your details</span>
                <span class="hc-step-hint">Who and where</span>
              </span>
            </button>

            <span class="hc-step-bar" aria-hidden="true">
              <span :style="`width: ${step === 2 ? 100 : 0}%`" />
            </span>

            <button
              type="button"
              class="hc-step"
              :class="{ 'is-active': step === 2 }"
              role="tab"
              :aria-selected="step === 2"
              @click="goStep(2)"
            >
              <span class="hc-step-num">2</span>
              <span class="hc-step-text">
                <span class="hc-step-label">The visit</span>
                <span class="hc-step-hint">When and what</span>
              </span>
            </button>
          </div>

          <form novalidate @submit.prevent="submit">
            <Transition name="hc-slide" mode="out-in">
              <!-- ---------------- step one ---------------- -->
              <div v-if="step === 1" key="one" class="hc-fields">
                <div class="hc-field-row">
                  <div :class="['hc-field', nameError ? 'is-invalid' : '']">
                    <label for="hc-name">Full name</label>
                    <input
                      id="hc-name"
                      v-model="form.name"
                      type="text"
                      autocomplete="name"
                      placeholder="As it should appear on the report"
                      
                    />
                    <p v-if="nameError" class="hc-error">{{ nameError }}</p>
                  </div>

                  <div :class="['hc-field', phoneError ? 'is-invalid' : '']">
                    <label for="hc-phone">Mobile number</label>
                    <input
                      id="hc-phone"
                      v-model="form.phone"
                      type="tel"
                      inputmode="numeric"
                      autocomplete="tel"
                      placeholder="01XXXXXXXXX"
                      maxlength="14"
                      @blur="touched.phone = true"
                    />
                    <p v-if="phoneError" class="hc-error">{{ phoneError }}</p>
                    <p v-else-if="touched.phone && form.phone && phoneLooksValid" class="hc-ok">
                      <UiIcon name="check" class="size-3" /> Looks right
                    </p>
                  </div>
                </div>

                <div class="hc-field-row">
                  <div :class="fieldClass('age')">
                    <label for="hc-age">Age <span class="hc-optional">optional</span></label>
                    <input id="hc-age" v-model="form.age" type="number" min="0" max="120" placeholder="Years" />
                    <p v-if="form.errors.age" class="hc-error">{{ form.errors.age }}</p>
                  </div>

                  <div :class="fieldClass('gender')">
                    <label for="hc-gender">Sex <span class="hc-optional">optional</span></label>
                    <select id="hc-gender" v-model="form.gender">
                      <option value="">Prefer not to say</option>
                      <option value="male">Male</option>
                      <option value="female">Female</option>
                      <option value="other">Other</option>
                    </select>
                    <p v-if="form.errors.gender" class="hc-error">{{ form.errors.gender }}</p>
                  </div>
                </div>

                <div :class="['hc-field', addressError ? 'is-invalid' : '']">
                  <label for="hc-address">Where should we come?</label>
                  <textarea
                    id="hc-address"
                    v-model="form.address"
                    rows="3"
                    placeholder="House, road, block — enough for our phlebotomist to find you"
                    
                  />
                  <p v-if="addressError" class="hc-error">{{ addressError }}</p>
                </div>

                <div :class="fieldClass('area')">
                  <label for="hc-area">Area <span class="hc-optional">optional</span></label>
                  <input id="hc-area" v-model="form.area" type="text" placeholder="Badda, Gulshan, Rampura…" />
                  <p v-if="form.errors.area" class="hc-error">{{ form.errors.area }}</p>
                </div>

                <div :class="fieldClass('email')">
                  <label for="hc-email">Email <span class="hc-optional">optional</span></label>
                  <input
                    id="hc-email"
                    v-model="form.email"
                    type="email"
                    autocomplete="email"
                    placeholder="For a copy of your confirmation"
                  />
                  <p v-if="form.errors.email" class="hc-error">{{ form.errors.email }}</p>
                </div>

                <button type="button" class="hc-btn hc-btn--primary hc-btn--wide" @click="goStep(2)">
                  Continue
                  <UiIcon name="arrow-right" class="size-4 hc-btn-arrow" />
                </button>
              </div>

              <!-- ---------------- step two ---------------- -->
              <div v-else key="two" class="hc-fields">
                <div :class="fieldClass('preferred_date')">
                  <label for="hc-date">Preferred day</label>
                  <input
                    id="hc-date"
                    v-model="form.preferred_date"
                    type="date"
                    :min="minDate"
                    :max="maxDate"
                  />
                  <p v-if="form.errors.preferred_date" class="hc-error">{{ form.errors.preferred_date }}</p>
                  <p v-else class="hc-help">Today is {{ today }}. We schedule up to 30 days ahead.</p>
                </div>

                <fieldset :class="fieldClass('preferred_slot')">
                  <legend>Time window</legend>
                  <div class="hc-slot-grid">
                    <label
                      v-for="slot in slots"
                      :key="slot.value"
                      class="hc-slot"
                      :class="{ 'is-selected': form.preferred_slot === slot.value }"
                    >
                      <input v-model="form.preferred_slot" type="radio" :value="slot.value" name="slot" />
                      <span class="hc-slot-time">{{ slot.label }}</span>
                      <span class="hc-slot-tick" aria-hidden="true">
                        <UiIcon name="check" class="size-3" />
                      </span>
                    </label>
                  </div>
                  <p v-if="form.errors.preferred_slot" class="hc-error">{{ form.errors.preferred_slot }}</p>
                </fieldset>

                <div :class="fieldClass('test_type')">
                  <label for="hc-test">What do you need? <span class="hc-optional">optional</span></label>
                  <select id="hc-test" v-model="form.test_type">
                    <option value="">I am not sure yet</option>
                    <option v-for="t in testTypes" :key="t.value" :value="t.value">{{ t.label }}</option>
                  </select>
                  <p v-if="form.errors.test_type" class="hc-error">{{ form.errors.test_type }}</p>
                </div>

                <div :class="fieldClass('notes')">
                  <label for="hc-notes">Anything we should know? <span class="hc-optional">optional</span></label>
                  <textarea
                    id="hc-notes"
                    v-model="form.notes"
                    rows="2"
                    placeholder="Tests your doctor ordered, or instructions for finding you"
                  />
                  <p v-if="form.errors.notes" class="hc-error">{{ form.errors.notes }}</p>
                </div>

                <label class="hc-consent" :class="{ 'is-invalid': form.errors.consent }">
                  <input v-model="form.consent" type="checkbox" />
                  <span>
                    I agree to a trained phlebotomist visiting this address, and to being called on
                    the number above to confirm.
                  </span>
                </label>
                <p v-if="form.errors.consent" class="hc-error">{{ form.errors.consent }}</p>

                <div class="hc-actions">
                  <button type="button" class="hc-btn hc-btn--ghost" @click="goStep(1)">Back</button>
                  <button
                    type="submit"
                    class="hc-btn hc-btn--primary hc-btn--grow"
                    :class="{ 'is-loading': form.processing }"
                    :disabled="form.processing"
                  >
                    <span class="hc-btn-label">{{ form.processing ? 'Sending your request…' : 'Request my visit' }}</span>
                    <span class="hc-spinner" aria-hidden="true" />
                  </button>
                </div>

                <p class="hc-legal">
                  You are requesting a visit, not booking one. Nothing is confirmed until our front
                  desk calls you. Prefer to talk? Call
                  <a :href="`tel:${hotline}`">{{ hotline }}</a>.
                </p>
              </div>
            </Transition>
          </form>
        </div>

        <!-- Right column: how it works -->
        <aside class="hc-side">
          <p class="hc-eyebrow">{{ how.badge }}</p>
          <h2 class="hc-side-title">{{ how.title }}</h2>

          <ol class="hc-timeline">
            <li v-for="(item, i) in how.items" :key="item.title" :style="`--d: ${400 + i * 90}ms`">
              <span class="hc-timeline-num">{{ item.number }}</span>
              <div>
                <p class="hc-timeline-title">{{ item.title }}</p>
                <p class="hc-timeline-body">{{ item.body }}</p>
              </div>
            </li>
          </ol>
        </aside>
      </section>

      <!-- ============================ Why us ========================== -->
      <section class="hc-container hc-why">
        <p class="hc-eyebrow">{{ why.badge }}</p>
        <h2 class="hc-why-title">{{ why.title }}</h2>
        <ul class="hc-why-grid">
          <li v-for="(item, i) in why.items" :key="item.title" :style="`--d: ${i * 70}ms`">
            <span class="hc-why-icon"><UiIcon :name="item.icon || 'check-circle'" class="size-5" /></span>
            <span>{{ item.title }}</span>
          </li>
        </ul>
      </section>
    </div>
  </FrontendLayout>
</template>

<style>
/* Scoped by the .hc-page prefix rather than by SFC scope, because the
   transitions below target children that Vue re-creates on each step. */
.hc-page {
  position: relative;
  overflow: hidden;
  background: #fff;
  color: #0a0a0a;
  font-family: Inter, ui-sans-serif, system-ui, sans-serif;
  padding-bottom: 90px;
}

.hc-container {
  position: relative;
  width: 100%;
  max-width: 1216px;
  margin-inline: auto;
  padding-inline: 20px;
}
@media (min-width: 768px) { .hc-container { padding-inline: 32px; } }

/* ------------------------------ ambience ------------------------------ */
.hc-aurora { position: absolute; inset: 0; pointer-events: none; z-index: 0; }
.hc-blob {
  position: absolute;
  border-radius: 999px;
  filter: blur(70px);
  opacity: 0.5;
  animation: hc-drift 22s ease-in-out infinite alternate;
}
.hc-blob--1 { width: 460px; height: 460px; top: -160px; right: -80px; background: #ffe2e4; }
.hc-blob--2 { width: 360px; height: 360px; top: 260px; left: -140px; background: #fff0e8; animation-delay: -7s; }
.hc-blob--3 { width: 300px; height: 300px; bottom: 40px; right: 10%; background: #fdecef; animation-delay: -14s; }

@keyframes hc-drift {
  from { transform: translate3d(0, 0, 0) scale(1); }
  to   { transform: translate3d(-40px, 40px, 0) scale(1.12); }
}

.hc-grid-lines {
  position: absolute;
  inset: 0;
  z-index: 0;
  pointer-events: none;
  background-image:
    linear-gradient(to right, rgba(224, 31, 41, 0.045) 1px, transparent 1px),
    linear-gradient(to bottom, rgba(224, 31, 41, 0.045) 1px, transparent 1px);
  background-size: 64px 64px;
  mask-image: radial-gradient(ellipse 70% 50% at 50% 0%, #000 40%, transparent 78%);
  -webkit-mask-image: radial-gradient(ellipse 70% 50% at 50% 0%, #000 40%, transparent 78%);
}

/* ------------------------------- hero -------------------------------- */
.hc-breadcrumb {
  display: flex; align-items: center; gap: 8px;
  padding-top: 32px;
  font-size: 12px; color: #6b7280;
  z-index: 1;
}

.hc-hero { padding-top: 28px; padding-bottom: 8px; z-index: 1; }

.hc-eyebrow {
  font-size: 12px; font-weight: 600; letter-spacing: 4px;
  text-transform: uppercase; color: #e01f29;
}

.hc-hero-title {
  margin-top: 14px;
  max-width: 760px;
  font-size: clamp(2.25rem, 5vw, 3.5rem);
  line-height: 1.06;
  font-weight: 600;
  letter-spacing: -0.02em;
  background: linear-gradient(120deg, #0a0a0a 30%, #e01f29 130%);
  -webkit-background-clip: text;
  background-clip: text;
  color: transparent;
}

.hc-hero-sub {
  margin-top: 18px; max-width: 620px;
  font-size: 1.0625rem; line-height: 1.75; color: #52525b;
}

.hc-hero-chips { display: flex; flex-wrap: wrap; gap: 10px; margin-top: 26px; }
.hc-chip {
  display: inline-flex; align-items: center; gap: 8px;
  padding: 8px 14px;
  border-radius: 999px;
  background: rgba(255, 255, 255, 0.75);
  border: 1px solid #eee;
  box-shadow: 0 1px 2px rgba(16, 24, 40, 0.04);
  font-size: 13px; font-weight: 500; color: #3f3f46;
  backdrop-filter: blur(8px);
}
.hc-chip-dot {
  width: 6px; height: 6px; border-radius: 999px; background: #e01f29;
  box-shadow: 0 0 0 0 rgba(224, 31, 41, 0.5);
  animation: hc-pulse 2.4s ease-out infinite;
}
@keyframes hc-pulse {
  0%   { box-shadow: 0 0 0 0 rgba(224, 31, 41, 0.45); }
  70%  { box-shadow: 0 0 0 8px rgba(224, 31, 41, 0); }
  100% { box-shadow: 0 0 0 0 rgba(224, 31, 41, 0); }
}

/* ------------------------------- layout ------------------------------- */
.hc-main {
  z-index: 1;
  display: grid;
  gap: 40px;
  margin-top: 36px;
  grid-template-columns: minmax(0, 1.15fr) minmax(0, 0.85fr);
  align-items: start;
}
@media (max-width: 980px) {
  .hc-main { grid-template-columns: minmax(0, 1fr); gap: 32px; }
}

/* ------------------------------- card --------------------------------- */
.hc-form-card {
  position: relative;
  border-radius: 26px;
  background: rgba(255, 255, 255, 0.86);
  border: 1px solid #ececec;
  box-shadow:
    0 1px 0 rgba(255, 255, 255, 0.9) inset,
    0 18px 44px -18px rgba(16, 24, 40, 0.16);
  backdrop-filter: blur(14px);
  padding: 26px;
}
@media (min-width: 768px) { .hc-form-card { padding: 34px; } }

/* ------------------------------ stepper ------------------------------- */
.hc-steps {
  display: flex; align-items: center; gap: 12px;
  margin-bottom: 26px;
  padding-bottom: 22px;
  border-bottom: 1px solid #f0f0f0;
}

.hc-step {
  display: inline-flex; align-items: center; gap: 10px;
  background: none; border: 0; cursor: pointer; padding: 0;
  text-align: left;
}

.hc-step-num {
  display: grid; place-items: center;
  width: 32px; height: 32px; flex-shrink: 0;
  border-radius: 999px;
  background: #f4f4f5; color: #71717a;
  font-size: 13px; font-weight: 600;
  transition: background-color 0.3s ease, color 0.3s ease, transform 0.3s ease;
}
.hc-step.is-active .hc-step-num { background: #e01f29; color: #fff; transform: scale(1.06); }
.hc-step.is-done .hc-step-num { background: #16a34a; color: #fff; }

.hc-step-text { display: flex; flex-direction: column; }
.hc-step-label { font-size: 13px; font-weight: 600; color: #3f3f46; }
.hc-step.is-active .hc-step-label { color: #0a0a0a; }
.hc-step-hint { font-size: 11px; color: #a1a1aa; }

.hc-step-bar {
  flex: 1; height: 3px; border-radius: 999px; background: #f0f0f0;
  overflow: hidden; min-width: 40px;
}
.hc-step-bar > span {
  display: block; height: 100%; border-radius: 999px;
  background: linear-gradient(90deg, #e01f29, #ff6b74);
  transition: width 0.55s cubic-bezier(0.22, 1, 0.36, 1);
}

/* ------------------------------- fields ------------------------------- */
.hc-fields { display: flex; flex-direction: column; gap: 18px; }
.hc-field-row { display: grid; gap: 16px; grid-template-columns: 1fr 1fr; }
@media (max-width: 560px) { .hc-field-row { grid-template-columns: 1fr; } }

.hc-field label,
.hc-field fieldset legend,
fieldset.hc-field legend {
  display: block;
  margin-bottom: 8px;
  font-size: 13px; font-weight: 600; color: #3f3f46;
}
.hc-optional { font-weight: 400; color: #a1a1aa; font-size: 11px; }

.hc-field input,
.hc-field select,
.hc-field textarea {
  width: 100%;
  border-radius: 14px;
  border: 1px solid #e4e4e7;
  background: #fff;
  padding: 13px 15px;
  font-size: 14px;
  color: #0a0a0a;
  transition: border-color 0.16s ease, box-shadow 0.16s ease, background-color 0.16s ease;
  outline: none;
}
.hc-field textarea { resize: vertical; min-height: 90px; line-height: 1.6; }
.hc-field input::placeholder,
.hc-field textarea::placeholder { color: #b4b4bb; }

.hc-field input:focus,
.hc-field select:focus,
.hc-field textarea:focus {
  border-color: #e01f29;
  box-shadow: 0 0 0 4px rgba(224, 31, 41, 0.1);
  background: #fff;
}

.hc-field.is-invalid input,
.hc-field.is-invalid select,
.hc-field.is-invalid textarea { border-color: #dc2626; background: #fffafa; }

.hc-error { margin-top: 7px; font-size: 12px; color: #dc2626; }
.hc-help { margin-top: 7px; font-size: 12px; color: #a1a1aa; }
.hc-ok {
  margin-top: 7px; font-size: 12px; color: #16a34a;
  display: inline-flex; align-items: center; gap: 5px;
}

fieldset.hc-field { border: 0; padding: 0; margin: 0; }

/* -------------------------------- slots ------------------------------- */
.hc-slot-grid {
  display: grid; gap: 10px;
  grid-template-columns: repeat(auto-fill, minmax(150px, 1fr));
}

.hc-slot {
  position: relative;
  display: flex; align-items: center; justify-content: center;
  padding: 13px 12px;
  border-radius: 13px;
  border: 1px solid #e4e4e7;
  background: #fff;
  cursor: pointer;
  font-size: 13px; font-weight: 500; color: #3f3f46;
  transition: border-color 0.18s ease, background-color 0.18s ease,
              color 0.18s ease, transform 0.18s ease, box-shadow 0.18s ease;
}
.hc-slot input { position: absolute; opacity: 0; pointer-events: none; }
.hc-slot:hover { border-color: #d4d4d8; transform: translateY(-1px); }
.hc-slot.is-selected {
  border-color: #e01f29;
  background: #fff5f5;
  color: #b3121a;
  box-shadow: 0 6px 16px -8px rgba(224, 31, 41, 0.6);
}
.hc-slot-tick {
  position: absolute; top: 7px; right: 7px;
  display: grid; place-items: center;
  width: 16px; height: 16px; border-radius: 999px;
  background: #e01f29; color: #fff;
  transform: scale(0); transition: transform 0.22s cubic-bezier(0.34, 1.56, 0.64, 1);
}
.hc-slot.is-selected .hc-slot-tick { transform: scale(1); }
.hc-slot:focus-within { box-shadow: 0 0 0 4px rgba(224, 31, 41, 0.1); }

/* ------------------------------- consent ------------------------------ */
.hc-consent {
  display: flex; gap: 11px; align-items: flex-start;
  padding: 14px 16px;
  border-radius: 14px;
  background: #fafafa;
  border: 1px solid #f0f0f0;
  font-size: 12.5px; line-height: 1.6; color: #52525b;
  cursor: pointer;
}
.hc-consent input {
  margin-top: 2px; width: 16px; height: 16px; flex-shrink: 0;
  accent-color: #e01f29; cursor: pointer;
}
.hc-consent.is-invalid { border-color: #dc2626; background: #fffafa; }

/* ------------------------------- buttons ------------------------------ */
.hc-btn {
  position: relative;
  display: inline-flex; align-items: center; justify-content: center; gap: 9px;
  height: 52px; padding-inline: 24px;
  border-radius: 999px;
  font-size: 14px; font-weight: 600;
  border: 1px solid transparent;
  cursor: pointer;
  transition: transform 0.18s ease, box-shadow 0.22s ease,
              background-color 0.2s ease, color 0.2s ease, border-color 0.2s ease;
  overflow: hidden;
}
.hc-btn--wide { width: 100%; }
.hc-btn--grow { flex: 1; }

.hc-btn--primary {
  background: #e01f29; color: #fff;
  box-shadow: 0 12px 26px -12px rgba(224, 31, 41, 0.75);
}
.hc-btn--primary:hover:not(:disabled) {
  transform: translateY(-2px);
  box-shadow: 0 18px 34px -14px rgba(224, 31, 41, 0.8);
}
.hc-btn--primary:active:not(:disabled) { transform: translateY(0); }

/* sheen that sweeps across on hover */
.hc-btn--primary::after {
  content: '';
  position: absolute; inset: 0;
  background: linear-gradient(110deg, transparent 25%, rgba(255,255,255,0.28) 50%, transparent 75%);
  transform: translateX(-120%);
  transition: transform 0.7s ease;
}
.hc-btn--primary:hover::after { transform: translateX(120%); }

.hc-btn--ghost {
  background: #fff; color: #3f3f46; border-color: #e4e4e7;
}
.hc-btn--ghost:hover { background: #fafafa; border-color: #d4d4d8; }

.hc-btn:disabled { opacity: 0.65; cursor: not-allowed; }
.hc-btn-arrow { transition: transform 0.2s ease; }
.hc-btn:hover .hc-btn-arrow { transform: translateX(3px); }

.hc-actions { display: flex; gap: 12px; }
@media (max-width: 480px) { .hc-actions { flex-direction: column-reverse; } }

.hc-btn-label { transition: opacity 0.2s ease; }
.hc-btn.is-loading .hc-btn-label { opacity: 0.85; }

.hc-spinner {
  position: absolute;
  width: 18px; height: 18px; right: 22px;
  border-radius: 999px;
  border: 2px solid rgba(255, 255, 255, 0.35);
  border-top-color: #fff;
  opacity: 0;
  animation: hc-spin 0.7s linear infinite;
  transition: opacity 0.2s ease;
}
.hc-btn.is-loading .hc-spinner { opacity: 1; }
@keyframes hc-spin { to { transform: rotate(360deg); } }

.hc-legal { font-size: 12px; line-height: 1.7; color: #a1a1aa; }
.hc-legal a { color: #e01f29; font-weight: 600; text-decoration: none; }

/* ------------------------------ side rail ----------------------------- */
.hc-side { padding-top: 6px; }
.hc-side-title {
  margin-top: 12px;
  font-size: 1.5rem; font-weight: 600; letter-spacing: -0.01em; color: #0a0a0a;
}

.hc-timeline { list-style: none; margin: 26px 0 0; padding: 0; }
.hc-timeline li {
  position: relative;
  display: flex; gap: 15px;
  padding-bottom: 24px;
  opacity: 0;
  animation: hc-rise 0.6s cubic-bezier(0.22, 1, 0.36, 1) forwards;
  animation-delay: var(--d, 0ms);
}
.hc-timeline li::before {
  content: '';
  position: absolute;
  left: 17px; top: 38px; bottom: 2px;
  width: 1.5px;
  background: linear-gradient(to bottom, #f0d4d6, transparent);
}
.hc-timeline li:last-child { padding-bottom: 0; }
.hc-timeline li:last-child::before { display: none; }

.hc-timeline-num {
  display: grid; place-items: center;
  width: 35px; height: 35px; flex-shrink: 0;
  border-radius: 999px;
  background: #fff;
  border: 1px solid #f0d4d6;
  color: #e01f29;
  font-size: 13px; font-weight: 700;
  box-shadow: 0 4px 12px -6px rgba(224, 31, 41, 0.4);
}
.hc-timeline-title { font-size: 14px; font-weight: 600; color: #0a0a0a; }
.hc-timeline-body { margin-top: 3px; font-size: 13px; line-height: 1.65; color: #71717a; }

/* -------------------------------- why --------------------------------- */
.hc-why { margin-top: 72px; z-index: 1; }
.hc-why-title {
  margin-top: 12px;
  font-size: clamp(1.5rem, 3vw, 2rem);
  font-weight: 600; letter-spacing: -0.01em;
}

.hc-why-grid {
  list-style: none; padding: 0;
  margin: 26px 0 0;
  display: grid; gap: 12px;
  grid-template-columns: repeat(auto-fill, minmax(240px, 1fr));
}
.hc-why-grid li {
  display: flex; align-items: center; gap: 12px;
  padding: 15px 17px;
  border-radius: 15px;
  background: #fff;
  border: 1px solid #f0f0f0;
  font-size: 13.5px; font-weight: 500; color: #27272a;
  opacity: 0;
  animation: hc-rise 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
  animation-delay: var(--d, 0ms);
  transition: transform 0.22s ease, box-shadow 0.22s ease, border-color 0.22s ease;
}
.hc-why-grid li:hover {
  transform: translateY(-3px);
  border-color: #f5d3d5;
  box-shadow: 0 14px 28px -18px rgba(224, 31, 41, 0.35);
}
.hc-why-icon {
  display: grid; place-items: center;
  width: 38px; height: 38px; flex-shrink: 0;
  border-radius: 11px;
  background: #fff1f2; color: #e01f29;
}

/* ------------------------------ success ------------------------------- */
.hc-success { margin-top: 34px; z-index: 1; }

.hc-success-card {
  position: relative;
  overflow: hidden;
  border-radius: 28px;
  padding: 46px 28px 40px;
  text-align: center;
  background:
    radial-gradient(120% 120% at 50% 0%, #fff 0%, #fff8f8 55%, #fff1f2 100%);
  border: 1px solid #f6dfe1;
  box-shadow:
    0 1px 0 rgba(255, 255, 255, 0.9) inset,
    0 30px 60px -30px rgba(224, 31, 41, 0.28);
  animation: hc-pop 0.55s cubic-bezier(0.22, 1.4, 0.5, 1) both;
}
@media (min-width: 768px) { .hc-success-card { padding: 56px 56px 48px; } }

@keyframes hc-pop {
  from { opacity: 0; transform: translateY(18px) scale(0.97); }
  to   { opacity: 1; transform: translateY(0) scale(1); }
}

/* animated tick */
.hc-tick { display: grid; place-items: center; margin-bottom: 20px; }
.hc-tick svg { width: 74px; height: 74px; }
.hc-tick-circle {
  stroke: #e01f29;
  stroke-width: 2.4;
  stroke-linecap: round;
  stroke-dasharray: 145;
  stroke-dashoffset: 145;
  animation: hc-draw 0.7s cubic-bezier(0.65, 0, 0.45, 1) 0.1s forwards;
}
.hc-tick-check {
  stroke: #e01f29;
  stroke-width: 3.2;
  stroke-linecap: round;
  stroke-linejoin: round;
  stroke-dasharray: 40;
  stroke-dashoffset: 40;
  animation: hc-draw 0.4s cubic-bezier(0.65, 0, 0.45, 1) 0.62s forwards;
}
@keyframes hc-draw { to { stroke-dashoffset: 0; } }

.hc-success-eyebrow {
  font-size: 11px; font-weight: 700; letter-spacing: 3.5px;
  text-transform: uppercase; color: #e01f29;
  animation: hc-rise 0.5s ease 0.35s both;
}
.hc-success-title {
  margin-top: 10px;
  font-size: clamp(1.6rem, 4vw, 2.3rem);
  font-weight: 600; letter-spacing: -0.02em;
  animation: hc-rise 0.5s ease 0.42s both;
}
.hc-success-lead {
  margin: 14px auto 0; max-width: 520px;
  font-size: 14.5px; line-height: 1.75; color: #52525b;
  animation: hc-rise 0.5s ease 0.5s both;
}

.hc-receipt {
  margin: 30px auto 0; max-width: 440px;
  border-radius: 16px;
  background: rgba(255, 255, 255, 0.85);
  border: 1px solid #f6dfe1;
  overflow: hidden;
  animation: hc-rise 0.5s ease 0.58s both;
}
.hc-receipt-row {
  display: flex; align-items: center; justify-content: space-between;
  gap: 16px;
  padding: 14px 20px;
  font-size: 13.5px;
}
.hc-receipt-row + .hc-receipt-row { border-top: 1px dashed #f2dfe1; }
.hc-receipt-row dt { color: #71717a; }
.hc-receipt-row dd { margin: 0; font-weight: 600; color: #0a0a0a; }
.hc-mono {
  font-family: ui-monospace, SFMono-Regular, Menlo, monospace;
  letter-spacing: 0.5px;
  color: #e01f29;
}

.hc-success-note {
  margin: 18px auto 0; max-width: 460px;
  font-size: 12.5px; line-height: 1.7; color: #a1a1aa;
  animation: hc-rise 0.5s ease 0.66s both;
}

.hc-success-actions {
  margin-top: 28px;
  display: flex; gap: 12px; justify-content: center; flex-wrap: wrap;
  animation: hc-rise 0.5s ease 0.74s both;
}

/* confetti burst */
.hc-confetti {
  position: absolute; inset: 0; pointer-events: none; overflow: hidden;
}
.hc-confetti span {
  position: absolute;
  top: 12%;
  left: calc(50% + (var(--i) - 7) * 26px);
  width: 7px; height: 7px;
  border-radius: 2px;
  background: hsl(calc(var(--i) * 27), 82%, 62%);
  opacity: 0;
  animation: hc-fall 1.5s cubic-bezier(0.2, 0.6, 0.3, 1) forwards;
  animation-delay: calc(0.55s + var(--i) * 30ms);
}
@keyframes hc-fall {
  0%   { opacity: 0; transform: translateY(-10px) rotate(0deg) scale(0.6); }
  12%  { opacity: 1; }
  100% { opacity: 0; transform: translateY(230px) rotate(420deg) scale(1); }
}

/* ----------------------------- transitions ---------------------------- */
.hc-anim-up {
  opacity: 0;
  animation: hc-rise 0.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
  animation-delay: var(--d, 0ms);
}
@keyframes hc-rise {
  from { opacity: 0; transform: translateY(16px); }
  to   { opacity: 1; transform: translateY(0); }
}

.hc-slide-enter-active { transition: opacity 0.32s ease, transform 0.32s cubic-bezier(0.22, 1, 0.36, 1); }
.hc-slide-leave-active { transition: opacity 0.16s ease, transform 0.16s ease; }
.hc-slide-enter-from { opacity: 0; transform: translateX(22px); }
.hc-slide-leave-to { opacity: 0; transform: translateX(-14px); }

.hc-swap-enter-active { transition: opacity 0.4s ease, transform 0.4s cubic-bezier(0.22, 1, 0.36, 1); }
.hc-swap-leave-active { transition: opacity 0.2s ease; }
.hc-swap-enter-from { opacity: 0; transform: translateY(14px); }
.hc-swap-leave-to { opacity: 0; }

/* --------------------------- reduced motion --------------------------- */
@media (prefers-reduced-motion: reduce) {
  .hc-page *,
  .hc-page *::before,
  .hc-page *::after {
    animation-duration: 0.001ms !important;
    animation-iteration-count: 1 !important;
    transition-duration: 0.001ms !important;
  }
  .hc-tick-circle, .hc-tick-check { stroke-dashoffset: 0; }
  .hc-confetti { display: none; }
}
</style>
