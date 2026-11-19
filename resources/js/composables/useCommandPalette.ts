import { ref } from 'vue';

// ADM-SCR-22: the command palette opens with `/` or Ctrl/⌘+K (CommandPalette, mounted in
// AdminLayout) and from the top-bar search field.
export const paletteOpen = ref(false);

export function useCommandPalette() {
    return {
        open: paletteOpen,
        show: (): void => {
            paletteOpen.value = true;
        },
    };
}
