import tailwindcss from "@tailwindcss/vite";

// https://nuxt.com/docs/api/configuration/nuxt-config
export default defineNuxtConfig({
  ssr: false,
  compatibilityDate: "2025-07-15",
  modules: ["@vueuse/nuxt", "@arcon.mobi/nuxt-cmdk", "motion-v/nuxt"],
  cmdk: {
    paletteShortcut: "mod+k",
    search: "fuzzy",
    sequenceTimeoutMs: 1500,
  },
  devtools: { enabled: false },
  imports: {
    dirs: ["composables/**"],
    presets: [
      {
        from: "@tanstack/vue-query",
        imports: ["useQuery", "useQueryClient", "useMutation", "useInfiniteQuery"],
      },
    ],
  },
  css: ["~/assets/css/main.css"],
  runtimeConfig: {
    public: {
      backendUrl: "http://localhost:8000",
      backendHostFromBrowser: false,
      reverbPort: 8090,
    },
  },
  nitro: {
    prerender: {
      // Windows packaging writes multiple routes under the same output directories.
      concurrency: process.env.NUXT_PUBLIC_BACKEND_HOST_FROM_BROWSER === "true" ? 1 : undefined,
    },
  },
  app: {
    head: {
      title: "Chase RMS",
      link: [{ rel: "icon", type: "image/png", href: "/favicon.png" }],
      htmlAttrs: {
        lang: "en",
      },
    },
  },
  vite: {
    plugins: [tailwindcss() as any],
  },
});
