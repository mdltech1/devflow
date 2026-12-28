const FALLBACK = 'Une erreur est survenue.'

export const errorMessage = (error, fallback = FALLBACK) => error.response?.data?.message || fallback

/** Premier message par champ (« tags.0 » → « tags »), ou `global` si l'erreur ne vise aucun champ. */
export function formErrors(error, fallback = FALLBACK) {
  const errors = error.response?.data?.errors
  if (!errors) return { global: errorMessage(error, fallback) }

  return Object.fromEntries(
    Object.entries(errors).map(([field, messages]) => [field.split('.')[0], messages[0]]),
  )
}
