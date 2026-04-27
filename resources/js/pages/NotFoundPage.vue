<template>
  <div class="page-404">
    <div class="page-404-inner">
      <div class="page-404-code">404</div>
      <div class="page-404-divider"></div>
      <div class="page-404-content">
        <h1 class="page-404-title">Page introuvable</h1>
        <p class="page-404-desc">La page que vous cherchez n'existe pas ou a été déplacée.</p>
        <div class="page-404-actions">
          <RouterLink to="/" class="btn-primary">Retour à l'accueil</RouterLink>
          <RouterLink to="/tags" class="btn-ghost">Explorer les tags</RouterLink>
        </div>
      </div>
    </div>
  </div>
</template>
