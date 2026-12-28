export function timeAgo(date) {
  const m = Math.floor((Date.now() - new Date(date).getTime()) / 60000)
  if (m < 1)   return 'à l\'instant'
  if (m < 60)  return `il y a ${m} min`
  const h = Math.floor(m / 60)
  if (h < 24)  return `il y a ${h} h`
  const d = Math.floor(h / 24)
  if (d < 30)  return `il y a ${d} j`
  if (d < 365) return `il y a ${Math.floor(d / 30)} mois`
  return new Date(date).toLocaleDateString('fr-FR', { month: 'short', year: 'numeric' })
}

// « API REST » → « api-rest », « Sécurité » → « securite », « C# » → « c# »
export function normalizeTag(input) {
  return input.normalize('NFD').trim().toLowerCase()
    .replace(/\s+/g, '-')
    .replace(/[^a-z0-9\-+#.]/g, '')
    .slice(0, 35)
}
