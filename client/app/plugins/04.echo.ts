import Echo from 'laravel-echo'
import Pusher from 'pusher-js'

export default defineNuxtPlugin(() => {
  const config = useRuntimeConfig()

  const backendUrl = config.public.backendUrl as string
  const wsHost = new URL(backendUrl).hostname
  const wsPort = Number(config.public.reverbPort)

  const echo = new Echo({
    broadcaster: 'reverb',
    key: 'chase-rms-key',
    Pusher,
    wsHost,
    wsPort,
    wssPort: wsPort,
    forceTLS: false,
    enabledTransports: ['ws'],
    authorizer: (channel: any) => ({
      authorize: (socketId: string, callback: (error: any, data: any) => void) => {
        $fetch(backendUrl + '/broadcasting/auth', {
          method: 'POST',
          credentials: 'include',
          headers: {
            'X-XSRF-TOKEN': useCookie('XSRF-TOKEN').value || '',
            'Accept': 'application/json',
          },
          body: { socket_id: socketId, channel_name: channel.name },
        })
          .then((response) => callback(null, response))
          .catch((error) => callback(error, null))
      },
    }),
  })

  return {
    provide: { echo },
  }
})
