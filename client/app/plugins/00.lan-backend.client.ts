export default defineNuxtPlugin(() => {
  const config = useRuntimeConfig();
  if (!config.public.backendHostFromBrowser) return;

  const backend = new URL(config.public.backendUrl);
  backend.hostname = window.location.hostname;
  config.public.backendUrl = backend.origin;
});
