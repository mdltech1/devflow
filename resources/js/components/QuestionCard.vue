<template>
  <article
    class="question-card"
    :class="{
      'question-card--accepted': question.accepted_answer_id,
      'question-card--answered': question.answers_count > 0 && !question.accepted_answer_id
    }"
  >
    <!-- Stats column -->
    <div class="question-card-stats">
      <div class="stat">
        <span class="stat-value" :class="{ 'stat-value--positive': question.votes_count > 0 }">
          {{ question.votes_count }}
        </span>
        <span class="stat-label">votes</span>
      </div>

      <div
        class="stat"
        :class="{
          'stat--accepted': question.accepted_answer_id,
          'stat--answered': question.answers_count > 0 && !question.accepted_answer_id
        }"
      >
        <span class="stat-value">{{ question.answers_count }}</span>
        <span class="stat-label">rép.</span>
      </div>

      <div class="stat stat--muted">
        <span class="stat-value">{{ formatViews(question.views) }}</span>
        <span class="stat-label">vues</span>
      </div>
    </div>

    <!-- Body -->
    <div class="question-card-body">
      <RouterLink :to="`/questions/${question.slug}`" class="question-title">
        {{ question.title }}
      </RouterLink>

      <p class="question-excerpt">{{ excerpt(question.body) }}</p>

      <div class="question-meta">
        <div class="tags">
          <RouterLink
            v-for="tag in question.tags"
            :key="tag.id"
            :to="`/?tag=${tag.slug}`"
            class="tag-pill"
            :style="{ '--tag-color': tag.color }"
          >{{ tag.name }}</RouterLink>
        </div>

        <div class="question-author">
          <img :src="question.user?.avatar_url" class="author-avatar" :alt="question.user?.name" />
          <RouterLink :to="`/users/${question.user?.username}`" class="author-name">
            {{ question.user?.name }}
          </RouterLink>
          <span class="author-rep">{{ question.user?.reputation }}</span>
          <span class="question-date">{{ timeAgo(question.created_at) }}</span>
        </div>
      </div>
    </div>
  </article>
</template>

<script setup>
defineProps({ question: Object })

function excerpt(body) {
  const text = (body ?? '').replace(/[#*`_>\[\]()!]/g, '').replace(/\n+/g, ' ').trim()
  return text.length > 160 ? text.slice(0, 160) + '…' : text
}

function formatViews(n) {
  if (n >= 1000000) return (n / 1000000).toFixed(1) + 'M'
  if (n >= 1000)    return (n / 1000).toFixed(1) + 'k'
  return n
}

function timeAgo(dateStr) {
  const diff = Date.now() - new Date(dateStr).getTime()
  const m = Math.floor(diff / 60000)
  if (m < 1)   return 'à l\'instant'
  if (m < 60)  return `il y a ${m}min`
  const h = Math.floor(m / 60)
  if (h < 24)  return `il y a ${h}h`
  const d = Math.floor(h / 24)
  if (d < 30)  return `il y a ${d}j`
  if (d < 365) return `il y a ${Math.floor(d / 30)}mois`
  return new Date(dateStr).toLocaleDateString('fr-FR', { month: 'short', year: 'numeric' })
}
</script>
