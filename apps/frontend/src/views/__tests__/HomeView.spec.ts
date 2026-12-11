import { describe, it, expect } from 'vitest'

import { mount } from '@vue/test-utils'
import HomeView from '@/views/HomeView.vue'

describe('HomeView', () => {
  it('shows the MenuChef title', () => {
    const wrapper = mount(HomeView)
    expect(wrapper.find('h1').text()).toBe('MenuChef')
  })
})
