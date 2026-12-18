<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Database;
use App\Models\Category;
use App\Services\AuditService;

/**
 * Gestão de categorias e subcategorias.
 */
final class CategoryController extends Controller
{
    public function index(): void
    {
        $categories = Category::allWithUsage();
        $subcategories = [];
        foreach ($categories as $category) {
            $subcategories[(int) $category['id']] = Category::subcategoriesOf((int) $category['id']);
        }

        $this->view('categories/index', [
            'title'        => 'Categorias',
            'pageTitle'    => 'Categorias',
            'pageSubtitle' => count($categories) . ' categoria(s) configurada(s)',
            'categories'   => $categories,
            'subcategories' => $subcategories,
            'icons'        => self::ICONS,
        ]);
    }

    public function store(): void
    {
        $data = $this->validateInput();
        if (Category::nameExists($data['name'])) {
            throw new \App\Core\ValidationException(['name' => 'Já existe uma categoria com este nome.'], $data);
        }

        $id = Category::create([
            'name'        => $data['name'],
            'color'       => $data['color'],
            'icon'        => $data['icon'],
            'description' => $data['description'] ?: null,
            'status'      => $data['status'],
        ]);

        AuditService::log('create', 'categories', $id, null, ['name' => $data['name']]);
        flash('success', 'Categoria criada com sucesso.');
        $this->redirect('categories');
    }

    public function update(string $id): void
    {
        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if (!$category) {
            abort(404, 'Categoria não encontrada.');
        }

        $data = $this->validateInput();
        if (Category::nameExists($data['name'], $categoryId)) {
            throw new \App\Core\ValidationException(['name' => 'Já existe uma categoria com este nome.'], $data);
        }

        Category::updateById($categoryId, [
            'name'        => $data['name'],
            'color'       => $data['color'],
            'icon'        => $data['icon'],
            'description' => $data['description'] ?: null,
            'status'      => $data['status'],
        ]);

        AuditService::log('update', 'categories', $categoryId, ['name' => $category['name']], ['name' => $data['name']]);
        flash('success', 'Categoria actualizada com sucesso.');
        $this->redirect('categories');
    }

    public function destroy(string $id): void
    {
        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if (!$category) {
            abort(404, 'Categoria não encontrada.');
        }

        $expenses = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE category_id = ?', [$categoryId]);
        if ($expenses > 0) {
            flash('error', 'Esta categoria possui despesas associadas. Desactive-a em vez de eliminar.');
            $this->redirect('categories');
        }

        AuditService::log('delete', 'categories', $categoryId, ['name' => $category['name']], null);
        Category::deleteById($categoryId);
        flash('success', 'Categoria eliminada.');
        $this->redirect('categories');
    }

    public function storeSubcategory(string $id): void
    {
        $categoryId = (int) $id;
        $category = Category::find($categoryId);
        if (!$category) {
            abort(404, 'Categoria não encontrada.');
        }

        $name = trim((string) $this->request->input('subcategory_name', ''));
        if ($name === '' || mb_strlen($name) < 2) {
            flash('error', 'Indique um nome válido para a subcategoria.');
            $this->redirect('categories');
        }
        if (Category::subcategoryNameExists($categoryId, $name)) {
            flash('error', 'Já existe uma subcategoria com este nome nesta categoria.');
            $this->redirect('categories');
        }

        $subId = Database::insert('subcategories', [
            'category_id' => $categoryId,
            'name'        => $name,
            'status'      => 'active',
        ]);

        AuditService::log('create', 'subcategories', $subId, null, ['name' => $name, 'category_id' => $categoryId]);
        flash('success', 'Subcategoria adicionada.');
        $this->redirect('categories');
    }

    public function destroySubcategory(string $id): void
    {
        $subId = (int) $id;
        $sub = Database::selectOne('SELECT * FROM subcategories WHERE id = ?', [$subId]);
        if (!$sub) {
            abort(404, 'Subcategoria não encontrada.');
        }

        $expenses = (int) Database::scalar('SELECT COUNT(*) FROM expenses WHERE subcategory_id = ?', [$subId]);
        if ($expenses > 0) {
            flash('error', 'Esta subcategoria possui despesas associadas e não pode ser eliminada.');
            $this->redirect('categories');
        }

        AuditService::log('delete', 'subcategories', $subId, ['name' => $sub['name']], null);
        Database::delete('subcategories', ['id' => $subId]);
        flash('success', 'Subcategoria eliminada.');
        $this->redirect('categories');
    }

    /** @return array<string,string> */
    private function validateInput(): array
    {
        $data = [
            'name'        => (string) $this->request->input('name', ''),
            'color'       => (string) $this->request->input('color', '#2563EB'),
            'icon'        => (string) $this->request->input('icon', 'wallet'),
            'description' => (string) $this->request->input('description', ''),
            'status'      => (string) $this->request->input('status', 'active'),
        ];

        return $this->validate($data, [
            'name'   => 'required|min:2|max:120',
            'color'  => 'required',
            'icon'   => 'required',
            'status' => 'required|in:active,inactive',
        ], [
            'name'   => 'nome',
            'color'  => 'cor',
            'icon'   => 'ícone',
            'status' => 'estado',
        ]);
    }

    /** Ícones disponíveis (Font Awesome). */
    public const ICONS = [
        'wallet', 'utensils', 'car', 'fuel', 'wifi', 'bolt', 'building', 'pen-tool',
        'cpu', 'wrench', 'plane', 'heart-pulse', 'graduation-cap', 'megaphone',
        'briefcase', 'circle-ellipsis', 'tag', 'home', 'phone', 'credit-card', 'truck',
    ];
}
