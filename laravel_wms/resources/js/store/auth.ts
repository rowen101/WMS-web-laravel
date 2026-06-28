import { defineStore } from 'pinia'
import { usePage } from '@inertiajs/vue3'
import { computed } from 'vue'

export interface User {
    id: number;
    name: string;
    email: string;
    email_verified_at?: string;
    // Add other properties as needed based on runtime usage
}

export const useAuthStore = defineStore('auth', {
  state: () => {
    const page = usePage()
    return {
      user: (page.props.auth?.user as User) || null,
      warehouse_id: 0,
    }
  },
  getters: {
    username: (state) => state.user?.name || 'Guest',
    isAuthenticated: (state) => !!state.user,
  },
  actions: {
    setUser(user: User) {
      this.user = user
    },
    setWarehouseId(id: number) {
      this.warehouse_id = id
    }
  }
})
