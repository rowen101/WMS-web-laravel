<script setup>
import { onMounted, ref } from 'vue'
import axios from 'axios'

const baseUrl = import.meta.env.VITE_API_BASE_URL || '' // Get base URL from environment variables
const qrdata = ref('')

onMounted(() => {
  axios
    .get(`${baseUrl}/api/connection`)
    .then((resp) => {
      // Check if the response is a full URL or needs base URL prepended
      qrdata.value = resp.data.img.startsWith('http') ? resp.data.img : `${baseUrl}${resp.data.img}`
    })
    .catch((error) => {
      console.error('Error fetching QR code:', error)
    })
})
</script>

<template>
  <div class="h-screen isolate bg-white flex justify-center items-center w-full flex-row">
    <div class="flex">
      <ul class="list-outside list-decimal m-5">
        <li>First Download App via Play Store</li>
        <li>Open the app and scan the QR code</li>
      </ul>
      <img v-if="qrdata" :src="qrdata" height="200" width="160" alt="QR Code" />
      <div v-else>Loading QR code...</div>
    </div>
  </div>
</template>
