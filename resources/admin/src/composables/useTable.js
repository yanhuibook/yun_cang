import { onMounted, ref } from 'vue';

export function useTable(fetcher, defaultPageSize = 10) {
  const list = ref([]);
  const total = ref(0);
  const page = ref(1);
  const pageSize = ref(defaultPageSize);
  const loading = ref(false);

  async function request(p, size) {
    const res = await fetcher({ page: p, page_size: size });
    list.value = res.data?.list ?? [];
    total.value = res.data?.total ?? 0;
  }

  async function load(p = page.value) {
    let target = p;
    loading.value = true;
    try {
      await request(target, pageSize.value);
      const maxPage = Math.max(1, Math.ceil(total.value / pageSize.value));
      if (target > maxPage) {
        target = maxPage;
        await request(target, pageSize.value);
      }
      page.value = target;
    } finally {
      loading.value = false;
    }
  }

  function setPageSize(size) {
    pageSize.value = size;
    return load(1);
  }

  onMounted(() => load(1));

  return { list, total, page, pageSize, loading, load, setPageSize };
}
