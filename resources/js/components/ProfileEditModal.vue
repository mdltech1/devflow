<template>
  <Teleport to="body">
    <Transition name="modal" appear>
      <div class="modal-backdrop" @click.self="$emit('close')">
        <div class="modal-box modal-box--wide">
          <div class="modal-edit-header">
            <div class="modal-edit-tabs">
              <button class="modal-edit-tab" :class="{ 'modal-edit-tab--active': tab === 'profile' }" @click="tab = 'profile'">Profil</button>
              <button class="modal-edit-tab" :class="{ 'modal-edit-tab--active': tab === 'password' }" @click="tab = 'password'">Mot de passe</button>
            </div>
            <button class="modal-close-btn" aria-label="Fermer" @click="$emit('close')">
              <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
            </button>
          </div>

          <!-- Profile form -->
          <form v-if="tab === 'profile'" @submit.prevent="saveProfile" class="modal-edit-form">
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Nom complet</label>
                <input v-model="profile.name" type="text" class="form-input" :class="{ 'form-input--error': errors.name }" maxlength="255" />
                <span v-if="errors.name" class="form-error">{{ errors.name }}</span>
              </div>
              <div class="form-group">
                <label class="form-label">Nom d'utilisateur</label>
                <input v-model="profile.username" type="text" class="form-input" :class="{ 'form-input--error': errors.username }" maxlength="50" />
                <span v-if="errors.username" class="form-error">{{ errors.username }}</span>
              </div>
            </div>
            <div class="form-group">
              <label class="form-label">Bio</label>
              <textarea v-model="profile.bio" class="form-textarea" rows="3" maxlength="500" placeholder="Parlez-nous de vous..."></textarea>
              <span class="form-counter" style="text-align:right">{{ (profile.bio||'').length }}/500</span>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Localisation</label>
                <input v-model="profile.location" type="text" class="form-input" maxlength="100" placeholder="Paris, France" />
              </div>
              <div class="form-group">
                <label class="form-label">Site web</label>
                <input v-model="profile.website" type="url" class="form-input" :class="{ 'form-input--error': errors.website }" placeholder="https://monsite.com" />
                <span v-if="errors.website" class="form-error">{{ errors.website }}</span>
              </div>
            </div>
            <div v-if="errors.global" class="alert-error">{{ errors.global }}</div>
            <div class="modal-actions" style="margin-top:8px">
              <button type="button" class="modal-btn modal-btn--cancel" @click="$emit('close')">Annuler</button>
              <button type="submit" class="modal-btn modal-btn--info" :disabled="saving">
                <span v-if="saving" class="spinner-sm"></span>
                <span v-else>Enregistrer</span>
              </button>
            </div>
          </form>

          <!-- Password form -->
          <form v-else @submit.prevent="savePassword" class="modal-edit-form">
            <div class="form-group">
              <label class="form-label">Mot de passe actuel</label>
              <input v-model="password.current_password" type="password" class="form-input" :class="{ 'form-input--error': errors.current_password }" autocomplete="current-password" />
              <span v-if="errors.current_password" class="form-error">{{ errors.current_password }}</span>
            </div>
            <div class="form-row">
              <div class="form-group">
                <label class="form-label">Nouveau mot de passe</label>
                <input v-model="password.password" type="password" class="form-input" :class="{ 'form-input--error': errors.password }" placeholder="Min. 8 caractères" autocomplete="new-password" />
                <span v-if="errors.password" class="form-error">{{ errors.password }}</span>
              </div>
              <div class="form-group">
                <label class="form-label">Confirmation</label>
                <input v-model="password.password_confirmation" type="password" class="form-input" placeholder="Répétez" autocomplete="new-password" />
              </div>
            </div>
            <div v-if="errors.global" class="alert-error">{{ errors.global }}</div>
            <div class="modal-actions" style="margin-top:8px">
              <button type="button" class="modal-btn modal-btn--cancel" @click="$emit('close')">Annuler</button>
              <button type="submit" class="modal-btn modal-btn--info" :disabled="saving">
                <span v-if="saving" class="spinner-sm"></span>
                <span v-else>Mettre à jour</span>
              </button>
            </div>
          </form>
        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { reactive, ref, watch } from 'vue'
import api from '../api'
import { useNotificationsStore } from '../stores/notifications'
import { formErrors } from '../utils/errors'

const props = defineProps({ user: { type: Object, required: true } })
const emit = defineEmits(['close', 'saved'])
const notify = useNotificationsStore()

const tab = ref('profile')
const saving = ref(false)
const errors = ref({})

const { name, username, bio, location, website } = props.user
const profile = reactive({ name, username, bio, location, website })
const password = reactive({ current_password: '', password: '', password_confirmation: '' })

watch(tab, () => { errors.value = {} })

async function submit(request, onSuccess) {
  errors.value = {}
  saving.value = true
  try {
    onSuccess(await request())
  } catch (e) {
    errors.value = formErrors(e)
  } finally {
    saving.value = false
  }
}

const saveProfile = () => submit(() => api.put('/me', profile), ({ data }) => {
  notify.add('Profil mis à jour.')
  emit('saved', data)
})

const savePassword = () => submit(() => api.put('/me/password', password), () => {
  notify.add('Mot de passe mis à jour. Vos autres appareils ont été déconnectés.')
  emit('close')
})
</script>
