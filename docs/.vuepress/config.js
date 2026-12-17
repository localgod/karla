import { viteBundler } from '@vuepress/bundler-vite'
import { defaultTheme } from '@vuepress/theme-default'
import { defineUserConfig } from 'vuepress'

export default defineUserConfig({
  bundler: viteBundler({
    // theme-default 2.0.0-rc.144 imports @vuepress/theme-helper, which isn't registered as a plugin, so VuePress leaves
    // it out of the SSR bundle and Node then fails to resolve the virtual '@internal/routes' module. Bundle it instead.
    viteOptions: { ssr: { noExternal: ['@vuepress/theme-helper'] } },
  }),
  theme: defaultTheme(),
  lang: 'en-US',
  title: 'Karla',
  description: 'Php ImageMagick wrapper with method chaining',
  base: "/karla/",
})