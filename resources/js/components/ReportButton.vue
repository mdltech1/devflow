<template>
  <div class="report-btn-wrapper" ref="wrapperRef">
    <button class="report-trigger-btn" :title="'Signaler ce contenu'" @click="toggle">
      <svg viewBox="0 0 20 20" fill="currentColor">
        <path fill-rule="evenodd" d="M3 6a3 3 0 013-3h10a1 1 0 01.8 1.6L14.25 7l2.55 2.4A1 1 0 0116 11H6a1 1 0 00-1 1v3a1 1 0 11-2 0V6z" clip-rule="evenodd"/>
      </svg>
      Signaler
    </button>

    <Teleport to="body">
      <Transition name="dropdown">
        <div v-if="open" class="report-dropdown" :style="dropdownStyle">
          <div class="report-dropdown-header">Pourquoi signalez-vous ce contenu ?</div>
          <ul class="report-reason-list">
            <li v-for="r in reasons" :key="r.value">
              <button
                class="report-reason-btn"
                :class="{ 'report-reason-btn--selected': selectedReason === r.value }"
                @click="selectedReason = r.value"
              >
                {{ r.label }}
              </button>
            </li>
          </ul>
          <div v-if="selectedReason" class="report-details-row">
            <textarea
              v-model="details"
              class="report-details-input"
              rows="2"
              maxlength="500"
              placeholder="Détails supplémentaires (facultatif)"
            ></textarea>
          </div>
          <div v-if="errorMsg" class="report-error">{{ errorMsg }}</div>
          <div class="report-dropdown-footer">
            <button class="report-cancel-btn" @click="close">Annuler</button>
            <button
              class="report-submit-btn"
              :disabled="!selectedReason || sending"
              @click="submit"
            >
              <span v-if="sending" class="spinner-sm"></span>
              <span v-else>Envoyer</span>
            </button>
          </div>
        </div>
      </Transition>
    </Teleport>
  </div>
</template>

<script setup>
import { ref, computed, onBeforeUnmount } from 'vue'
import api from '../api'
import { useNotificationsStore } from '../stores/notifications'
import { useAuthStore } from '../stores/auth'
import { useRouter } from 'vue-router'

const props = defineProps({
  type: { type: String, required: true }, // 'question' | 'answer'
  id:   { type: Number, required: true },
})

const notify  = useNotificationsStore()
const auth    = useAuthStore()
const router  = useRouter()

const open           = ref(false)
const wrapperRef     = ref(null)
const selectedReason = ref('')
const details        = ref('')
const sending        = ref(false)
const errorMsg       = ref('')
const dropdownStyle  = ref({})

const reasons = [
  { value: 'spam',          label: 'Spam ou publicité' },
  { value: 'inappropriate', label: 'Contenu inapproprié' },
  { value: 'offensive',     label: 'Contenu offensant ou haineux' },
  { value: 'duplicate',     label: 'Doublon' },
  { value: 'misleading',    label: 'Informations trompeuses' },
  { value: 'other',         label: 'Autre raison' },
]

function toggle() {
  if (!auth.user) {
    router.push('/login')
    return
  }
  if (open.value) { close(); return }

  const rect = wrapperRef.value?.getBoundingClientRect()
  if (rect) {
    dropdownStyle.value = {
      top:   `${rect.bottom + window.scrollY + 6}px`,
      left:  `${Math.min(rect.left, window.innerWidth - 300)}px`,
    }
  }
  open.value = true
  errorMsg.value = ''
  document.addEventListener('click', onOutsideClick, true)
}

function close() {
  open.value = false
  selectedReason.value = ''
  details.value = ''
  errorMsg.value = ''
  document.removeEventListener('click', onOutsideClick, true)
}

function onOutsideClick(e) {
  if (!wrapperRef.value?.contains(e.target) && !e.target.closest('.report-dropdown')) {
    close()
  }
}

async function submit() {
  if (!selectedReason.value || sending.value) return
  sending.value = true
  errorMsg.value = ''
  try {
    await api.post(`/${props.type}s/${props.id}/report`, {
      reason:  selectedReason.value,
      details: details.value || null,
    })
    close()
    notify.add('Signalement enregistré. Merci.')
  } catch (e) {
    errorMsg.value = e.response?.data?.message || 'Une erreur est survenue.'
  } finally {
    sending.value = false
  }
}

onBeforeUnmount(close)
</script>
