import { onMounted, ref } from 'vue';

export function useTable(fetcher, pageSize = 10) {
  const list = ref([]);
  const total = ref(0);
  const page = ref(1);
  const loading = ref(false);

  async function load(p = 1) {
    page.value = p;
    loading.value = true;
    try {
      const res = await fetcher({ page: p, page_size: pageSize });
      list.value = res.data?.list ?? [];
      total.value = res.data?.total ?? 0;
    } finally {
      loading.value = false;
    }
  }

  onMounted(() => load(1));

  return { list, total, page, loading, load, pageSize };
}
