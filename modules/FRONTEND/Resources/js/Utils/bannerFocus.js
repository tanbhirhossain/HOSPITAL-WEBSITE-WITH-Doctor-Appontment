// Focal point for the wide 1800x410 department/centre banners.
//
// These banners are built as a panorama: the subject is concentrated in the
// right third and the left two thirds are empty background (the live site
// overlays its page title there). When such an image is dropped into a narrow
// box, a blanket `object-position: right` over-crops some subjects and a centre
// crop shows nothing but blank space.
//
// The values below were measured per image: slide the crop window that matches
// the card's aspect ratio across the banner and pick the position with the most
// edge energy (i.e. the most subject detail). `card` targets the tall 176x189
// home tiles, `hero` the 600x430 page heroes and `wide` the low 580x224 strips.
const FOCUS = {
  'cen-cancer-care-center': { card: 79, hero: 84, wide: 70 },
  'cen-fertility-research-center': { card: 73, hero: 77, wide: 70 },
  'cen-hepatobiliary-pancreatic-surgery-center': { card: 85, hero: 80, wide: 70 },
  'cen-hypospadias-center': { card: 79, hero: 78, wide: 69 },
  'cen-laser-proctology-surgery-center': { card: 81, hero: 79, wide: 67 },
  'cen-plastic-aesthetic-laser-surgery-center': { card: 81, hero: 84, wide: 70 },
  'dep-cardiology': { card: 82, hero: 81, wide: 70 },
  'dep-colorectal-surgery': { card: 84, hero: 79, wide: 70 },
  'dep-dermatology-venereology': { card: 77, hero: 76, wide: 70 },
  'dep-diabetics-hormone-nutrition': { card: 74, hero: 80, wide: 70 },
  'dep-ent': { card: 89, hero: 82, wide: 70 },
  'dep-general-laparoscopic-laser-surgery': { card: 76, hero: 79, wide: 70 },
  'dep-gynecology-obstetrics': { card: 73, hero: 78, wide: 70 },
  'dep-haematology': { card: 75, hero: 80, wide: 70 },
  'dep-hepatobiliary-pancreatic-surgery': { card: 82, hero: 79, wide: 65 },
  'dep-hepatology-gastroenterology': { card: 75, hero: 80, wide: 70 },
  'dep-interventional-pain-medicine': { card: 84, hero: 80, wide: 70 },
  'dep-medicine': { card: 80, hero: 79, wide: 70 },
  'dep-nephrology': { card: 89, hero: 82, wide: 70 },
  'dep-neuro-medicine': { card: 83, hero: 78, wide: 65 },
  'dep-neuro-surgery': { card: 79, hero: 82, wide: 70 },
  'dep-oncology': { card: 78, hero: 76, wide: 70 },
  'dep-orthopedics': { card: 89, hero: 84, wide: 70 },
  'dep-pediatric': { card: 80, hero: 76, wide: 70 },
  'dep-pediatric-hematology-and-oncology': { card: 77, hero: 78, wide: 70 },
  'dep-pediatric-surgeon': { card: 80, hero: 76, wide: 70 },
  'dep-physical-medicine-rehabilitation': { card: 76, hero: 78, wide: 70 },
  'dep-plastic-aesthetic-laser-surgery': { card: 89, hero: 84, wide: 70 },
  'dep-psychiatrist': { card: 72, hero: 78, wide: 70 },
  'dep-respiratory-and-medicine': { card: 74, hero: 80, wide: 70 },
  'dep-surgical-oncology': { card: 80, hero: 81, wide: 70 },
  'dep-thoracic-surgery': { card: 77, hero: 77, wide: 70 },
  'dep-urology': { card: 84, hero: 82, wide: 69 },
  'dep-vascular-surgeon': { card: 89, hero: 84, wide: 70 },
}

const FALLBACK = '50% 50%'

export function isBanner(src) {
  return typeof src === 'string' && /\.webp$/i.test(src)
}

export function bannerFocus(src, variant = 'card') {
  if (!isBanner(src)) return FALLBACK
  const key = src.split('/').pop().replace(/\.webp$/i, '')
  const entry = FOCUS[key]
  if (!entry) return '70% 50%'
  const x = entry[variant] ?? entry.card
  return `${x}% 50%`
}

export default FOCUS
