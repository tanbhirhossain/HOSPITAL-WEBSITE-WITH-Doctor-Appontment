<script setup>
import { computed, onBeforeUnmount, onMounted, ref } from 'vue'
import { Head, Link } from '@inertiajs/vue3'
import UiIcon from '../../Components/UiIcon.vue'
import FrontendLayout from '../../Layouts/FrontendLayout.vue'

const props = defineProps({
  unit: { type: Object, default: null },
  group: { type: Object, default: null },
  hotline: { type: String, default: '10699' },
})

const selected = ref(null)
const members = computed(() => (Array.isArray(props.group?.members) ? props.group.members : []))
const memberCount = computed(() => members.value.length)
const memberCountLabel = computed(() => String(memberCount.value).padStart(2, '0'))

const memberInitials = (name) => {
  const words = String(name || '').trim().split(/\s+/).filter(Boolean)
  return words.slice(0, 2).map((word) => word.charAt(0)).join('').toUpperCase() || 'AMZ'
}

const close = () => {
  selected.value = null
}

const openProfile = (member) => {
  selected.value = member
}

const onKey = (event) => {
  if (event.key === 'Escape' && selected.value) close()
}

onMounted(() => window.addEventListener('keydown', onKey))
onBeforeUnmount(() => window.removeEventListener('keydown', onKey))
</script>

<template>
  <Head :title="`${group?.title || 'Team'} | AMZ Hospital`" />

  <FrontendLayout>
    <div class="tm-page">
      <section class="tm-hero">
        <span class="tm-hero__orb tm-hero__orb--one" aria-hidden="true"></span>
        <span class="tm-hero__orb tm-hero__orb--two" aria-hidden="true"></span>
        <div class="tm-shell">
          <nav class="tm-breadcrumb" aria-label="Breadcrumb">
            <Link href="/">Home</Link>
            <UiIcon name="chevron-right" class="size-3" />
            <Link href="/critical-care">Critical Care</Link>
            <template v-if="unit">
              <UiIcon name="chevron-right" class="size-3" />
              <Link :href="unit.url || `/critical-care/${unit.slug}`">{{ unit.title }}</Link>
            </template>
            <UiIcon name="chevron-right" class="size-3" />
            <span>{{ group?.title || 'Team' }}</span>
          </nav>

          <div v-if="group" class="tm-hero__content">
            <div class="tm-hero__copy">
              <p class="tm-eyebrow"><span></span> Meet the people behind the care</p>
              <h1>{{ group.title }}</h1>
              <p class="tm-hero__lead">
                {{ group.lead || 'Meet the dedicated professionals who support care in this unit.' }}
              </p>
              <div class="tm-hero__context">
                <span>AMZ Hospital</span>
                <span v-if="unit">{{ unit.title }}</span>
              </div>
            </div>
            <div class="tm-hero__stat" aria-label="Team member count">
              <span class="tm-hero__stat-number">{{ memberCountLabel }}</span>
              <span class="tm-hero__stat-caption">{{ memberCount === 1 ? 'team profile' : 'team profiles' }}</span>
              <span class="tm-hero__stat-mark" aria-hidden="true"><UiIcon name="users" class="size-5" /></span>
            </div>
          </div>

          <div v-else class="tm-missing">
            <p class="tm-eyebrow"><span></span> Critical care</p>
            <h1>We could not find that team.</h1>
            <p>The team page may have been moved or unpublished.</p>
            <Link href="/critical-care" class="tm-button tm-button--primary">Browse critical care</Link>
          </div>
        </div>
      </section>

      <section v-if="group" class="tm-directory">
        <div class="tm-shell">
          <div class="tm-directory__heading">
            <div>
              <p class="tm-directory__eyebrow">A closer introduction</p>
              <h2>Meet your care team</h2>
              <p>Select a profile to see the information available for each team member.</p>
            </div>
            <div class="tm-count-pill">
              <span class="tm-count-pill__dot"></span>
              {{ memberCount }} {{ memberCount === 1 ? 'profile' : 'profiles' }}
            </div>
          </div>

          <div v-if="members.length" class="tm-member-grid">
            <button
              v-for="(member, index) in members"
              :key="member.id || member.name"
              type="button"
              class="tm-member-card"
              :style="{ animationDelay: (index * 65) + 'ms' }"
              :aria-label="'View profile for ' + member.name"
              aria-haspopup="dialog"
              @click="openProfile(member)"
            >
              <span class="tm-member-card__visual">
                <img
                  v-if="member.photo"
                  :src="member.photo"
                  :alt="member.name"
                  loading="lazy"
                  decoding="async"
                />
                <span v-else class="tm-member-card__fallback">{{ memberInitials(member.name) }}</span>
                <span class="tm-member-card__shade" aria-hidden="true"></span>
                <span v-if="member.role" class="tm-member-card__role">{{ member.role }}</span>
                <span class="tm-member-card__open" aria-hidden="true"><UiIcon name="arrow-right" class="size-4" /></span>
              </span>
              <span class="tm-member-card__body">
                <span class="tm-member-card__name">{{ member.name }}</span>
                <span v-if="member.qualification" class="tm-member-card__qualification">{{ member.qualification }}</span>
                <span v-else class="tm-member-card__qualification tm-member-card__qualification--muted">AMZ care team</span>
                <span class="tm-member-card__action">
                  <span>View profile</span>
                  <UiIcon name="arrow-right" class="size-4" />
                </span>
              </span>
            </button>
          </div>

          <div v-else class="tm-empty-state">
            <span class="tm-empty-state__icon"><UiIcon name="users" class="size-6" /></span>
            <h3>Profiles are being prepared</h3>
            <p>Contact the hospital if you need help reaching this care team.</p>
            <a :href="`tel:${hotline}`" class="tm-button tm-button--primary">Call {{ hotline }}</a>
          </div>

          <div class="tm-directory__footer">
            <Link :href="unit?.url || '/critical-care'" class="tm-return-link">
              <UiIcon name="chevron-left" class="size-4" />
              Back to {{ unit?.title || 'critical care' }}
            </Link>
            <a :href="`tel:${hotline}`" class="tm-contact-link">Contact the care team <UiIcon name="arrow-right" class="size-4" /></a>
          </div>
        </div>
      </section>
    </div>
  </FrontendLayout>

  <Teleport to="body">
    <Transition name="tm-profile">
      <div
        v-if="selected"
        class="tm-profile-backdrop"
        role="dialog"
        aria-modal="true"
        :aria-label="'Profile for ' + selected.name"
        @click.self="close"
      >
        <article class="tm-profile-card">
          <div class="tm-profile-card__visual">
            <img v-if="selected.photo" :src="selected.photo" :alt="selected.name" />
            <span v-else class="tm-profile-card__fallback">{{ memberInitials(selected.name) }}</span>
            <span class="tm-profile-card__shade" aria-hidden="true"></span>
            <span class="tm-profile-card__visual-label">AMZ HOSPITAL · CARE TEAM</span>
          </div>
          <div class="tm-profile-card__content">
            <button type="button" class="tm-profile-card__close" aria-label="Close profile" @click="close">
              <UiIcon name="x" class="size-5" />
            </button>
            <p class="tm-profile-card__eyebrow">Team member profile</p>
            <h2>{{ selected.name }}</h2>
            <p v-if="selected.role" class="tm-profile-card__role">{{ selected.role }}</p>
            <div v-if="selected.qualification" class="tm-profile-card__qualification">
              <span></span>
              {{ selected.qualification }}
            </div>
            <p v-if="selected.bio" class="tm-profile-card__bio">{{ selected.bio }}</p>
            <p v-else class="tm-profile-card__bio tm-profile-card__bio--muted">
              For appointments or team enquiries, please contact AMZ Hospital.
            </p>
            <div class="tm-profile-card__actions">
              <Link v-if="selected.url" :href="selected.url" class="tm-button tm-button--primary">Full profile</Link>
              <a :href="`tel:${hotline}`" class="tm-button tm-button--secondary">Call {{ hotline }}</a>
            </div>
          </div>
        </article>
      </div>
    </Transition>
  </Teleport>
</template>

<style scoped>
.tm-page { min-height: 100%; background: #fff; color: #211d22; }
.tm-shell { width: calc(100% - 40px); max-width: 1200px; margin: 0 auto; }
.tm-hero {
  position: relative;
  overflow: hidden;
  padding: 1.8rem 0 4.5rem;
  background:
    radial-gradient(ellipse at 12% 5%, rgba(255, 255, 255, 0.98), transparent 36%),
    linear-gradient(128deg, #fffafa 0%, #f8f1f4 57%, #f5f6f9 100%);
}
.tm-hero__orb { position: absolute; border-radius: 50%; pointer-events: none; }
.tm-hero__orb--one { top: -220px; right: 8%; width: 520px; height: 520px; border: 1px solid rgba(159, 18, 57, 0.08); background: radial-gradient(circle, rgba(251, 207, 232, 0.2), transparent 67%); }
.tm-hero__orb--two { bottom: -240px; left: -170px; width: 460px; height: 460px; background: rgba(254, 205, 211, 0.22); filter: blur(46px); }
.tm-breadcrumb { position: relative; z-index: 1; display: flex; flex-wrap: wrap; align-items: center; gap: 0.55rem; color: #837982; font-size: 0.78rem; }
.tm-breadcrumb a { color: inherit; text-decoration: none; transition: color 180ms ease; }
.tm-breadcrumb a:hover { color: #9f1239; }
.tm-breadcrumb > span:last-child { color: #443c44; font-weight: 650; }
.tm-hero__content { position: relative; z-index: 1; display: grid; grid-template-columns: minmax(0, 1fr) 190px; align-items: end; gap: 3rem; padding-top: 5.2rem; }
.tm-eyebrow,
.tm-directory__eyebrow,
.tm-profile-card__eyebrow {
  display: inline-flex;
  align-items: center;
  gap: 0.65rem;
  margin: 0;
  color: #9f1239;
  font-size: 0.67rem;
  font-weight: 800;
  letter-spacing: 0.22em;
  line-height: 1.6;
  text-transform: uppercase;
}
.tm-eyebrow > span { width: 24px; height: 1px; background: #be123c; }
.tm-hero__copy h1,
.tm-missing h1 { max-width: 780px; margin: 1rem 0 0; color: #17151a; font-size: clamp(2.55rem, 5.8vw, 4.7rem); font-weight: 650; letter-spacing: -0.065em; line-height: 1.03; text-wrap: balance; }
.tm-hero__lead { max-width: 700px; margin: 1.25rem 0 0; color: #69616a; font-size: 1.06rem; line-height: 1.8; }
.tm-hero__context { display: flex; flex-wrap: wrap; gap: 0.55rem; margin-top: 1.45rem; }
.tm-hero__context span { border: 1px solid rgba(159, 18, 57, 0.12); border-radius: 999px; padding: 0.45rem 0.8rem; background: rgba(255,255,255,0.68); color: #6e5a64; font-size: 0.72rem; font-weight: 650; }
.tm-hero__stat { display: flex; min-height: 168px; flex-direction: column; align-items: flex-start; justify-content: center; border: 1px solid rgba(159, 18, 57, 0.13); border-radius: 24px; padding: 1.25rem; background: rgba(255, 255, 255, 0.7); box-shadow: 0 18px 42px rgba(74, 32, 49, 0.07); backdrop-filter: blur(14px); }
.tm-hero__stat-number { color: #9f1239; font-size: 3.1rem; font-weight: 750; letter-spacing: -0.075em; line-height: 1; font-variant-numeric: tabular-nums; }
.tm-hero__stat-caption { margin-top: 0.5rem; color: #716871; font-size: 0.78rem; font-weight: 650; }
.tm-hero__stat-mark { display: grid; width: 31px; height: 31px; place-items: center; margin-top: 0.8rem; border-radius: 10px; background: #fbedf1; color: #9f1239; }
.tm-directory { padding: 4.75rem 0 5rem; background: #fff; }
.tm-directory__heading { display: flex; align-items: end; justify-content: space-between; gap: 2rem; margin-bottom: 1.8rem; }
.tm-directory__eyebrow { color: #a14a66; font-size: 0.64rem; letter-spacing: 0.18em; }
.tm-directory__heading h2 { margin: 0.4rem 0 0; color: #211d22; font-size: clamp(1.8rem, 3vw, 2.6rem); font-weight: 700; letter-spacing: -0.05em; line-height: 1.14; }
.tm-directory__heading p:not(.tm-directory__eyebrow) { margin: 0.55rem 0 0; color: #7b737b; font-size: 0.9rem; line-height: 1.65; }
.tm-count-pill { display: inline-flex; flex: 0 0 auto; align-items: center; gap: 0.55rem; border: 1px solid #efe5e9; border-radius: 999px; padding: 0.65rem 0.95rem; background: #fdf9fb; color: #655b63; font-size: 0.76rem; font-weight: 700; }
.tm-count-pill__dot { width: 7px; height: 7px; border-radius: 50%; background: #be123c; box-shadow: 0 0 0 4px rgba(190,18,60,.09); }
.tm-member-grid { display: grid; grid-template-columns: repeat(3, minmax(0, 1fr)); gap: 1.2rem; }
.tm-member-card {
  display: flex;
  min-width: 0;
  flex-direction: column;
  overflow: hidden;
  border: 1px solid #ebe6e8;
  border-radius: 23px;
  padding: 0;
  background: #fff;
  box-shadow: 0 8px 28px rgba(28, 20, 25, 0.045);
  color: inherit;
  cursor: pointer;
  text-align: left;
  animation: tm-card-arrive 580ms cubic-bezier(.2,.7,.25,1) backwards;
  animation-delay: 0ms;
  transition: border-color 240ms ease, box-shadow 280ms ease, transform 280ms ease;
}
.tm-member-card:hover,
.tm-member-card:focus-visible { border-color: rgba(190, 18, 60, 0.28); box-shadow: 0 22px 52px rgba(47, 20, 31, 0.13); transform: translateY(-6px); }
.tm-member-card:focus-visible { outline: 3px solid rgba(190,18,60,.35); outline-offset: 4px; }
.tm-member-card__visual { position: relative; display: block; overflow: hidden; aspect-ratio: 1 / 1.12; background: linear-gradient(145deg, #f5e8ed, #eee9ed 55%, #f8f4f6); }
.tm-member-card__visual img { display: block; width: 100%; height: 100%; object-fit: cover; object-position: center 22%; transition: transform 600ms cubic-bezier(.2,.7,.25,1), filter 400ms ease; }
.tm-member-card:hover .tm-member-card__visual img,
.tm-member-card:focus-visible .tm-member-card__visual img { filter: saturate(1.05); transform: scale(1.045); }
.tm-member-card__fallback { display: grid; width: 100%; height: 100%; place-items: center; background: radial-gradient(circle at 50% 36%, #fff 0 14%, transparent 14.5%), linear-gradient(145deg, #f8e9ee, #eee4e9); color: #9f1239; font-size: 3.2rem; font-weight: 750; letter-spacing: -0.06em; }
.tm-member-card__shade { position: absolute; inset: 35% 0 0; background: linear-gradient(180deg, transparent, rgba(20, 12, 17, 0.36)); pointer-events: none; }
.tm-member-card__role { position: absolute; right: 0.85rem; bottom: 0.85rem; left: 0.85rem; display: inline-flex; width: fit-content; max-width: calc(100% - 1.7rem); border: 1px solid rgba(255,255,255,.35); border-radius: 999px; padding: 0.5rem 0.7rem; background: rgba(34, 20, 28, 0.54); color: #fff; font-size: 0.68rem; font-weight: 700; line-height: 1.25; backdrop-filter: blur(10px); }
.tm-member-card__open { position: absolute; top: 0.85rem; right: 0.85rem; display: grid; width: 38px; height: 38px; place-items: center; border: 1px solid rgba(255,255,255,.48); border-radius: 50%; background: rgba(255,255,255,.88); color: #9f1239; opacity: 0; transform: translateY(5px); transition: opacity 220ms ease, transform 220ms ease; }
.tm-member-card:hover .tm-member-card__open,
.tm-member-card:focus-visible .tm-member-card__open { opacity: 1; transform: translateY(0); }
.tm-member-card__body { display: flex; min-height: 164px; flex: 1; flex-direction: column; align-items: flex-start; padding: 1.15rem 1.2rem 1.05rem; }
.tm-member-card__name { color: #211d22; font-size: 1.05rem; font-weight: 750; letter-spacing: -0.025em; line-height: 1.35; }
.tm-member-card__qualification { display: block; margin-top: 0.4rem; color: #766d75; font-size: 0.77rem; line-height: 1.55; }
.tm-member-card__qualification--muted { color: #a49aa1; }
.tm-member-card__action { display: flex; width: 100%; align-items: center; justify-content: space-between; gap: 0.5rem; margin-top: auto; padding-top: 1rem; color: #9f1239; font-size: 0.78rem; font-weight: 750; }
.tm-member-card__action svg { transition: transform 200ms ease; }
.tm-member-card:hover .tm-member-card__action svg,
.tm-member-card:focus-visible .tm-member-card__action svg { transform: translateX(4px); }
.tm-directory__footer { display: flex; align-items: center; justify-content: space-between; gap: 1rem; border-top: 1px solid #f0eaed; margin-top: 2.5rem; padding-top: 1.3rem; }
.tm-return-link,
.tm-contact-link { display: inline-flex; align-items: center; gap: 0.55rem; color: #8f2343; font-size: 0.82rem; font-weight: 700; text-decoration: none; transition: color 180ms ease, gap 180ms ease; }
.tm-return-link:hover,
.tm-contact-link:hover { gap: 0.75rem; color: #881337; }
.tm-contact-link { color: #786c74; }
.tm-empty-state { display: flex; min-height: 300px; flex-direction: column; align-items: center; justify-content: center; border: 1px dashed #e7d9df; border-radius: 24px; padding: 2rem; background: linear-gradient(135deg, #fff, #fdf8fa); text-align: center; }
.tm-empty-state__icon { display: grid; width: 55px; height: 55px; place-items: center; border-radius: 18px; background: #fbedf1; color: #9f1239; }
.tm-empty-state h3 { margin: 1rem 0 0; color: #211d22; font-size: 1.2rem; font-weight: 750; }
.tm-empty-state p { max-width: 440px; margin: 0.45rem 0 1rem; color: #7b737b; font-size: 0.88rem; line-height: 1.65; }
.tm-button { display: inline-flex; min-height: 44px; align-items: center; justify-content: center; border-radius: 999px; padding: 0.7rem 1.05rem; font-size: 0.81rem; font-weight: 750; text-decoration: none; transition: background 180ms ease, box-shadow 180ms ease, transform 180ms ease; }
.tm-button:hover { transform: translateY(-1px); }
.tm-button--primary { background: #a80f3b; color: #fff; box-shadow: 0 8px 18px rgba(159,18,57,.18); }
.tm-button--primary:hover { background: #881337; }
.tm-button--secondary { border: 1px solid #e9dfe4; background: #fff; color: #332a31; }
.tm-button--secondary:hover { background: #fbf5f7; }
.tm-missing { position: relative; z-index: 1; max-width: 720px; padding: 5rem 0 2rem; }
.tm-missing > p:not(.tm-eyebrow) { margin: 1rem 0 1.2rem; color: #756d75; line-height: 1.7; }
.tm-profile-backdrop { position: fixed; z-index: 10000; inset: 0; display: grid; place-items: center; overflow-y: auto; padding: 24px; background: rgba(19, 13, 18, 0.68); backdrop-filter: blur(9px); }
.tm-profile-card { display: grid; width: min(880px, 100%); max-height: 90vh; grid-template-columns: minmax(230px, 0.85fr) minmax(0, 1.15fr); overflow: hidden; border: 1px solid rgba(255,255,255,.45); border-radius: 28px; background: #fff; box-shadow: 0 35px 100px rgba(0,0,0,.3); }
.tm-profile-card__visual { position: relative; min-height: 470px; overflow: hidden; background: linear-gradient(145deg, #f7e7ec, #e9dfe5); }
.tm-profile-card__visual > img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; object-position: center 20%; }
.tm-profile-card__fallback { display: grid; width: 100%; height: 100%; min-height: 470px; place-items: center; color: #9f1239; font-size: 4rem; font-weight: 750; }
.tm-profile-card__shade { position: absolute; inset: 45% 0 0; background: linear-gradient(180deg, transparent, rgba(20,12,17,.52)); }
.tm-profile-card__visual-label { position: absolute; bottom: 1.2rem; left: 1.2rem; color: #fff; font-size: 0.62rem; font-weight: 800; letter-spacing: 0.18em; }
.tm-profile-card__content { position: relative; display: flex; flex-direction: column; overflow-y: auto; padding: clamp(2rem, 4vw, 3.2rem); }
.tm-profile-card__close { position: absolute; top: 1rem; right: 1rem; display: grid; width: 40px; height: 40px; place-items: center; border: 1px solid #eee7ea; border-radius: 50%; background: #fff; color: #786c74; cursor: pointer; transition: background 180ms ease, color 180ms ease, transform 180ms ease; }
.tm-profile-card__close:hover { background: #fbedf1; color: #9f1239; transform: rotate(6deg); }
.tm-profile-card__close:focus-visible { outline: 3px solid rgba(190,18,60,.35); outline-offset: 2px; }
.tm-profile-card__eyebrow { margin: 1rem 3rem 0 0; color: #a14a66; font-size: 0.62rem; letter-spacing: 0.18em; }
.tm-profile-card__content h2 { margin: 0.55rem 0 0; color: #211d22; font-size: clamp(1.75rem, 3vw, 2.45rem); font-weight: 750; letter-spacing: -0.055em; line-height: 1.12; }
.tm-profile-card__role { margin: 0.55rem 0 0; color: #9f1239; font-size: 0.9rem; font-weight: 700; line-height: 1.5; }
.tm-profile-card__qualification { display: flex; align-items: flex-start; gap: 0.55rem; margin-top: 1.1rem; color: #675e66; font-size: 0.8rem; line-height: 1.6; }
.tm-profile-card__qualification > span { width: 7px; height: 7px; flex: 0 0 auto; margin-top: 0.42rem; border-radius: 50%; background: #be123c; box-shadow: 0 0 0 4px rgba(190,18,60,.09); }
.tm-profile-card__bio { margin: 1.35rem 0 0; color: #665e66; font-size: 0.91rem; line-height: 1.8; }
.tm-profile-card__bio--muted { color: #8c838a; }
.tm-profile-card__actions { display: flex; flex-wrap: wrap; gap: 0.65rem; margin-top: auto; padding-top: 2rem; }
.tm-profile-enter-active,
.tm-profile-leave-active { transition: opacity 220ms ease; }
.tm-profile-enter-from,
.tm-profile-leave-to { opacity: 0; }
.tm-profile-enter-active .tm-profile-card,
.tm-profile-leave-active .tm-profile-card { transition: transform 260ms cubic-bezier(.2,.7,.25,1), opacity 220ms ease; }
.tm-profile-enter-from .tm-profile-card,
.tm-profile-leave-to .tm-profile-card { opacity: 0; transform: translateY(16px) scale(.985); }
@keyframes tm-card-arrive { from { opacity: 0; transform: translateY(16px); } to { opacity: 1; transform: translateY(0); } }
@media (max-width: 960px) {
  .tm-member-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); }
  .tm-hero__content { grid-template-columns: minmax(0, 1fr) 160px; gap: 1.6rem; }
}
@media (max-width: 700px) {
  .tm-shell { width: calc(100% - 32px); }
  .tm-hero { padding-bottom: 3.3rem; }
  .tm-hero__content { grid-template-columns: 1fr; gap: 1.6rem; padding-top: 3.6rem; }
  .tm-hero__stat { min-height: 0; flex-direction: row; align-items: center; justify-content: flex-start; gap: 0.8rem; padding: 1rem; }
  .tm-hero__stat-number { font-size: 2.35rem; }
  .tm-hero__stat-caption { margin: 0; }
  .tm-hero__stat-mark { margin: 0 0 0 auto; }
  .tm-directory { padding: 3.3rem 0 3.8rem; }
  .tm-directory__heading { align-items: flex-start; flex-direction: column; gap: 1rem; }
  .tm-directory__footer { align-items: flex-start; flex-direction: column; }
  .tm-profile-backdrop { padding: 12px; }
  .tm-profile-card { max-height: 94vh; grid-template-columns: 1fr; overflow-y: auto; border-radius: 22px; }
  .tm-profile-card__visual { min-height: 0; height: 245px; }
  .tm-profile-card__fallback { min-height: 245px; font-size: 3.4rem; }
  .tm-profile-card__content { overflow: visible; padding: 1.5rem; }
}
@media (max-width: 560px) {
  .tm-shell { width: calc(100% - 28px); }
  .tm-member-grid { grid-template-columns: 1fr; gap: 1rem; }
  .tm-member-card__visual { aspect-ratio: 1 / 0.95; }
  .tm-member-card__body { min-height: 150px; }
  .tm-count-pill { font-size: 0.72rem; }
}
@media (prefers-reduced-motion: reduce) {
  .tm-member-card { animation: none; transition: none; }
  .tm-member-card:hover,
  .tm-member-card:focus-visible,
  .tm-button:hover { transform: none; }
  .tm-member-card__visual img,
  .tm-member-card__open,
  .tm-member-card__action svg,
  .tm-profile-card__close,
  .tm-button,
  .tm-return-link,
  .tm-contact-link { transition: none; }
  .tm-profile-enter-active,
  .tm-profile-leave-active,
  .tm-profile-enter-active .tm-profile-card,
  .tm-profile-leave-active .tm-profile-card { transition: none; }
}
</style>
