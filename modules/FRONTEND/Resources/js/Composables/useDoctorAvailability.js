/**
 * Client for the public availability API.
 *
 * The booking journey and the doctor profile both need the same two
 * questions — which dates are free, and which slots on a date — so they
 * share this rather than each rolling their own fetch.
 */

async function getJson(url) {
  const res = await fetch(url, { headers: { Accept: 'application/json' } })

  if (!res.ok) {
    return null
  }

  return res.json().catch(() => null)
}

export function useDoctorAvailability() {
  /**
   * @returns {Promise<Record<string, {available: boolean, free: number, total: number}>>}
   */
  async function loadMonth(doctorId, year, month) {
    if (!doctorId) return {}

    const stamp = `${year}-${String(month).padStart(2, '0')}`
    const json = await getJson(
      `/appointments/availability?doctor_id=${doctorId}&month=${stamp}`,
    )

    return json?.days ?? {}
  }

  /**
   * @returns {Promise<Array<Record<string, unknown>>>}
   */
  async function loadSlots(doctorId, date) {
    if (!doctorId || !date) return []

    const json = await getJson(
      `/appointments/slots?doctor_id=${doctorId}&date=${date}`,
    )

    return Array.isArray(json?.slots) ? json.slots : []
  }

  /**
   * @returns {Promise<Array<{date: string, weekday: string, day: number, free: number, total: number}>>}
   */
  async function loadUpcoming(doctorId, limit = 5) {
    if (!doctorId) return []

    const json = await getJson(
      `/appointments/upcoming?doctor_id=${doctorId}&limit=${limit}`,
    )

    return Array.isArray(json?.dates) ? json.dates : []
  }

  return { loadMonth, loadSlots, loadUpcoming }
}
