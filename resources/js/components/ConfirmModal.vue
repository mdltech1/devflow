<template>
  <Teleport to="body">
    <Transition name="modal">
      <div v-if="modelValue" class="modal-backdrop" @click.self="$emit('cancel')">
        <div class="modal-box" role="dialog" aria-modal="true" :aria-labelledby="uid + '-title'">

          <!-- Icon -->
          <div class="modal-icon" :class="`modal-icon--${variant}`">
            <svg v-if="variant === 'danger'" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M10.29 3.86L1.82 18a2 2 0 001.71 3h16.94a2 2 0 001.71-3L13.71 3.86a2 2 0 00-3.42 0z"/>
              <line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/>
            </svg>
            <svg v-else viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"/><line x1="12" y1="8" x2="12" y2="12"/><line x1="12" y1="16" x2="12.01" y2="16"/>
            </svg>
          </div>

          <!-- Content -->
          <div class="modal-content">
            <h2 class="modal-title" :id="uid + '-title'">{{ title }}</h2>
            <p class="modal-desc">{{ description }}</p>
          </div>

          <!-- Actions -->
          <div class="modal-actions">
            <button class="modal-btn modal-btn--cancel" @click="$emit('cancel')" :disabled="loading">
              {{ cancelLabel }}
            </button>
            <button class="modal-btn" :class="`modal-btn--${variant}`" @click="$emit('confirm')" :disabled="loading">
              <span v-if="loading" class="spinner-sm"></span>
              <span v-else>{{ confirmLabel }}</span>
            </button>
          </div>

        </div>
      </div>
    </Transition>
  </Teleport>
</template>

<script setup>
import { computed } from 'vue'

const props = defineProps({
  modelValue:   { type: Boolean, default: false },
  title:        { type: String,  default: 'Confirmer la suppression' },
  description:  { type: String,  default: 'Cette action est irréversible.' },
  confirmLabel: { type: String,  default: 'Supprimer' },
  cancelLabel:  { type: String,  default: 'Annuler' },
  variant:      { type: String,  default: 'danger' },
  loading:      { type: Boolean, default: false },
})

defineEmits(['update:modelValue', 'confirm', 'cancel'])

const uid = computed(() => 'modal-' + Math.random().toString(36).slice(2, 7))
</script>
