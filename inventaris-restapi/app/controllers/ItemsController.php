<?php
class ItemsController extends RestController
{
    // 1. Daftar barang + filter + sort
    public function index(array $params = []): void
    {
        $this->boot();
        $this->requirePermission('items.view');

        $page = $this->page();
        $perPage = $this->perPage();
        $search = $this->request->queryString('search');
        $category = $this->request->queryString('category');
        $sort = $this->request->queryString('sort', '-created_at');
        $trashed = filter_var($this->request->queryString('trashed', '0'), FILTER_VALIDATE_BOOLEAN);

        if ($trashed) {
            $this->requirePermission('items.restore');
        }

        $result = $this->items()->paginate(
            $perPage, $page, $search, $category, $trashed, $sort
        );

        $pagination = $this->pagination($result, 'items', $page, $perPage, [
            'search' => $search, 'category' => $category,
            'sort' => $sort, 'trashed' => $trashed ? '1' : '',
        ]);

        ApiResponse::success(
            $result['data'], 200, $pagination['meta'], $pagination['links'],
            ['ETag' => ApiResponse::hash($result['data'])]
        );
    }

    // 2. Tambah barang + idempotency 
    public function store(array $params = []): void
    {
        $this->boot();
        $this->requirePermission('items.create');

        $idempotency = $this->idempotency(); // replay jika key sama
        $data = $this->validate($this->rules());
        $payload = $this->withDefaults($data);

        try {
            $this->items()->create($payload);
        } catch (PDOException $e) {
            Logger::error('API create item failed', ['error' => $e->getMessage()]);
            ApiResponse::conflict('Barang gagal disimpan. Kode mungkin sudah dipakai.');
        }

        $id = $this->items()->lastId();
        $item = $this->items()->find($id);
        $location = $this->request->apiUrl('items/' . $id);

        $response = ApiResponse::payload($item, 201, [], [
            'self' => $location,
            'collection' => $this->request->apiUrl('items'),
        ], 'Barang berhasil dibuat.');

        $this->rememberIdempotency($idempotency, $response, 201, ['Location' => $location]);
        ApiResponse::json($response, 201, ['Location' => $location]);
    }

    // 3. PUT vs PATCH 
    public function update(array $params = []): void { $this->replace($params, false); }
    public function patch(array $params = []): void  { $this->replace($params, true); }

    private function replace(array $params, bool $partial): void
    {
        $this->boot();
        $this->requirePermission('items.update');

        $id = $this->idOr404($params['id'] ?? null, 'Barang tidak ditemukan.');
        $item = $this->items()->find($id);
        if (!$item) { ApiResponse::notFound('Barang tidak ditemukan.'); }

        $input = $this->request->json();
        $source = $partial ? array_merge($item, $input) : $input;

        $data = $this->validate($this->rules($id), $source);
        $payload = $this->withDefaults($data);

        try {
            $this->items()->update($id, $payload);
        } catch (PDOException $e) {
            ApiResponse::conflict('Barang gagal diperbarui. Kode mungkin sudah dipakai.');
        }

        ApiResponse::success($this->items()->find($id), 200, [], [
            'self' => $this->request->apiUrl('items/' . $id),
        ], [], 'Barang berhasil diperbarui.');
    }

    // 4. Soft delete
    public function destroy(array $params = []): void
    {
       
        $this->items()->softDelete($id); 
        ApiResponse::noContent();       
    }

    // 5. Restore 
    public function restore(array $params = []): void
    {
       
        $item = $this->items()->find($id, true);
        if (!$item) { ApiResponse::notFound('Barang tidak ditemukan, termasuk di tempat sampah.'); }
        if ($item['deleted_at'] === null) { ApiResponse::conflict('Barang tidak sedang dihapus.'); }

        $this->items()->restore($id);
      }
}