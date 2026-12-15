@extends('layouts.app')
@section('title', 'Material Master')
@section('content')
@include('admin.partials.image-popover')
@php($canManageMaterials = auth()->user()->role === 'admin')
@if(session('success'))<div class="alert alert-success" role="status">{{ session('success') }}</div>@endif
@if($errors->any())<div class="alert alert-danger"><ul class="mb-0">@foreach($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul></div>@endif
<style>
#taxonomyModal .modal-dialog{max-width:min(1200px,calc(100vw - 2rem))}
.material-page-header{position:sticky;top:0;z-index:1020;background:#fff}
.taxonomy-subcategory-update{min-width:0}
.taxonomy-subcategory-update .form-control,.taxonomy-subcategory-update .form-select{min-width:0}
.search-suggest-menu{position:absolute;top:calc(100% + 4px);left:0;right:0;z-index:1080;max-height:240px;overflow-y:auto;background:#fff;border:1px solid #ced4da;border-radius:.5rem;box-shadow:0 .35rem 1rem rgba(0,0,0,.15);padding:.3rem;display:none}
.search-suggest-menu.show{display:block}
.search-suggest-option{display:block;width:100%;border:0;border-radius:.3rem;background:#fff;color:#212529;text-align:left;padding:.45rem .65rem;white-space:nowrap;overflow:hidden;text-overflow:ellipsis}
.search-suggest-option:hover,.search-suggest-option:focus,.search-suggest-option.active{background:#f1f3f5;color:#111;outline:0}
</style>
<div class="card shadow-sm border-0 mb-4 material-page-header"><div class="card-body d-flex justify-content-between align-items-center">
 <div><h5 class="mb-1 fw-bold"><i class="bi bi-box-seam me-2"></i>Material Master</h5><small class="text-muted">Standard material data used by BOM, MRP, inventory and purchasing.</small></div>
 @if($canManageMaterials)<div class="d-flex gap-2"><button class="btn btn-outline-secondary" data-bs-toggle="modal" data-bs-target="#taxonomyModal">Manage categories</button><button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#mappingModal">Map supplier</button><button class="btn btn-primary" onclick="newMaterial()">Add material</button></div>@endif
</div></div>
<form method="GET" class="row g-2 mb-3 align-items-end">
 @foreach(['mapping_category_id', 'mapping_subcategory_id', 'mapping_search', 'mapping_supplier_sort', 'mapping_page'] as $key)@if(request()->filled($key))<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif
 @endforeach
 <div class="col-12 col-md-4"><label for="materialSearch" class="form-label">Search materials or item code</label><div class="position-relative"><input id="materialSearch" name="material_search" value="{{ request('material_search') }}" class="form-control" list="materialSearchSuggestions" placeholder="NPL code, old code, item code, name..."><datalist id="materialSearchSuggestions">@foreach($materialSearchSuggestions as $suggestion)<option value="{{ $suggestion }}">@endforeach</datalist></div></div>
 <div class="col-12 col-md-3"><label class="form-label">Category</label><select id="materialCategoryFilter" name="category_id" class="form-select"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) request('category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
 <div class="col-12 col-md-3"><label class="form-label">Subcategory</label><select id="materialSubcategoryFilter" name="subcategory_id" class="form-select"><option value="">All subcategories</option>@foreach($subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category="{{ $subcategory->category_id }}" @selected((string) request('subcategory_id') === (string) $subcategory->id)>{{ $subcategory->name }}</option>@endforeach</select></div>
 <div class="col-12 col-md-auto d-flex gap-2"><button class="btn btn-dark"><i class="bi bi-search me-1"></i>Search</button><a class="btn btn-outline-secondary" href="{{ route('admin.master-data.materials', request()->only(['mapping_category_id', 'mapping_subcategory_id', 'mapping_search', 'mapping_supplier_sort', 'mapping_page'])) }}">Reset</a></div>
</form>
<div class="card shadow-sm border-0 mb-4">
 @if($canManageMaterials)<div class="card-header bg-white"><form method="GET" action="{{ route('admin.master-data.materials.copy') }}" id="copySelectedMaterials" class="d-flex align-items-center gap-2 flex-wrap"><button id="copySelectedButton" class="btn btn-outline-primary" disabled><i class="bi bi-copy me-1"></i>Copy selected (<span id="selectedMaterialCount">0</span>)</button><small class="text-muted"></small></form></div>@endif
 <div class="table-responsive"><table class="table table-hover align-middle mb-0">
 <thead class="table-light"><tr>@if($canManageMaterials)<th><input type="checkbox" id="selectPageMaterials" class="form-check-input" aria-label="Select all materials on this page"></th>@endif<th>Code</th><th>Old Code</th><th>Name</th><th>Category</th><th>Subcategory</th><th>Color / Size</th><th>Unit</th><th>Suppliers</th><th>Used by item codes</th>@if($canManageMaterials)<th class="text-end">Action</th>@endif</tr></thead>
 <tbody>@forelse($materials as $material)<tr>
 @if($canManageMaterials)<td><input type="checkbox" name="ids[]" value="{{ $material->id }}" form="copySelectedMaterials" class="form-check-input material-copy-selection" aria-label="Select {{ $material->internal_code }}"></td>@endif
 <td><code>@include('admin.partials.image-trigger', ['imageUrl' => !empty($material->image_path) ? route('admin.master-data.material-image', $material->id, false) : null, 'imageLabel' => $material->internal_code])</code></td><td><code>{{ $material->old_code ?: '-' }}</code></td><td class="fw-semibold">@include('admin.partials.image-trigger', ['imageUrl' => !empty($material->image_path) ? route('admin.master-data.material-image', $material->id, false) : null, 'imageLabel' => $material->material_name])</td><td><span class="badge bg-info">{{ $material->category_name ?: ucfirst($material->material_type) }}</span></td><td>{{ $material->subcategory_name ?: '-' }}</td><td>{{ $material->color ?: '-' }} / {{ $material->size ?: '-' }}</td><td>{{ $material->unit }}</td><td>{{ $material->vendor_count }}</td><td>@php($itemCodes = $materialUsageById->get($material->id, collect())) @if($itemCodes->isNotEmpty())<button type="button" class="btn btn-sm btn-outline-primary material-usage-button" data-material-code="{{ $material->internal_code }}" data-item-codes='@json($itemCodes)'>{{ $itemCodes->count() }} item code(s)</button>@else<span class="text-muted">0</span>@endif</td>
 @if($canManageMaterials)<td class="text-end text-nowrap"><a href="{{ route('admin.master-data.materials.copy', ['ids' => [$material->id]]) }}" class="btn btn-sm btn-outline-primary" aria-label="Copy {{ $material->internal_code }}"><i class="bi bi-copy me-1"></i>Copy</a> <button class="btn btn-sm btn-warning" onclick='editMaterial(@json($material))'><i class="bi bi-pencil"></i></button></td>@endif</tr>@empty<tr><td colspan="{{ $canManageMaterials ? 11 : 9 }}" class="text-center text-muted py-4">No materials yet.</td></tr>@endforelse</tbody>
</table></div><div class="card-footer">{{ $materials->links() }}</div></div>
<div class="modal fade" id="materialUsageModal" tabindex="-1" aria-labelledby="materialUsageTitle" aria-hidden="true"><div class="modal-dialog modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title" id="materialUsageTitle">Item codes using material</h5><button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button></div><div class="modal-body"><div class="text-muted small mb-2" id="materialUsageCode"></div><ul class="list-group list-group-flush" id="materialUsageList"></ul></div></div></div></div>
@if($canManageMaterials)<div class="card shadow-sm border-0" id="materialMappings"><div class="card-header fw-bold">Material–supplier mappings</div>
<div class="card-body"><form method="GET" action="{{ route('admin.master-data.materials') }}#materialMappings" class="row g-2 align-items-end">
 @foreach(['category_id', 'subcategory_id', 'page'] as $key)@if(request()->filled($key))<input type="hidden" name="{{ $key }}" value="{{ request($key) }}">@endif
 @endforeach
 <div class="col-12 col-lg-4"><label for="mappingSearch" class="form-label">Search materials and suppliers</label><div class="position-relative"><input id="mappingSearch" name="mapping_search" value="{{ request('mapping_search') }}" class="form-control" list="mappingSearchSuggestions" placeholder="Material, old code, supplier, item code, description or color code"><datalist id="mappingSearchSuggestions">@foreach($mappingSearchSuggestions as $suggestion)<option value="{{ $suggestion }}">@endforeach</datalist></div></div>
 <div class="col-md-4 col-lg-2"><label for="mappingSupplierSort" class="form-label">Sort by Code</label><select id="mappingSupplierSort" name="mapping_supplier_sort" class="form-select"><option value="code_asc" @selected(request('mapping_supplier_sort', 'code_asc') !== 'code_desc')>Ascending</option><option value="code_desc" @selected(request('mapping_supplier_sort') === 'code_desc')>Descending</option></select></div>
 <div class="col-md-4 col-lg-2"><label for="mappingCategoryFilter" class="form-label">Category</label><select id="mappingCategoryFilter" name="mapping_category_id" class="form-select"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}" @selected((string) request('mapping_category_id') === (string) $category->id)>{{ $category->name }}</option>@endforeach</select></div>
 <div class="col-md-4 col-lg-2"><label for="mappingSubcategoryFilter" class="form-label">Subcategory</label><select id="mappingSubcategoryFilter" name="mapping_subcategory_id" class="form-select"><option value="">All subcategories</option>@foreach($subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category="{{ $subcategory->category_id }}" @selected((string) request('mapping_subcategory_id') === (string) $subcategory->id)>{{ $subcategory->name }}</option>@endforeach</select></div>
 <div class="col-md-auto d-flex gap-2"><button class="btn btn-dark"><i class="bi bi-search me-1"></i>Search</button><a class="btn btn-outline-secondary" href="{{ route('admin.master-data.materials', request()->only(['category_id', 'subcategory_id', 'page'])) }}#materialMappings">Reset</a></div>
</form></div>
<div class="table-responsive"><table class="table table-sm align-middle mb-0"><thead><tr><th>Material</th><th>Old Code</th><th>Supplier</th><th>Supplier item code</th><th>Product Description</th><th>Color code</th><th>Unit price</th><th>Lead time</th><th>Default</th><th></th></tr></thead><tbody>
 @forelse($vendorMappings as $mapping)<tr><td>{{ $mapping->internal_code }} — {{ $mapping->material_name }}</td><td>{{ $mapping->material_old_code ?: '-' }}</td><td>{{ $mapping->supplier_code }} — {{ $mapping->supplier_name }}</td><td>{{ $mapping->vendor_item_code ?: '-' }}</td><td>{{ $mapping->supplier_description ?? '-' }}</td><td>{{ $mapping->supplier_color_code ?? '-' }}</td><td>{{ number_format($mapping->unit_price, 4) }}</td><td>{{ $mapping->lead_time_days }} days</td><td>{{ $mapping->is_default_vendor ? 'Yes' : 'No' }}</td><td><div class="d-flex gap-2"><button type="button" class="btn btn-sm btn-warning" onclick='editMaterialMapping(@json($mapping))' aria-label="Edit mapping"><i class="bi bi-pencil"></i></button><form method="POST" action="{{ route('admin.master-data.material-vendors.destroy', $mapping->id) }}" onsubmit="return confirm('Delete this mapping?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div></td></tr>@empty<tr><td colspan="10" class="text-center text-muted py-3">No mappings yet.</td></tr>@endforelse
</tbody></table></div><div class="card-footer">{{ $vendorMappings->links() }}</div></div>

<div class="modal fade" id="materialModal"><div class="modal-dialog modal-lg modal-dialog-scrollable"><form id="materialForm" method="POST" enctype="multipart/form-data" action="{{ route('admin.master-data.materials.store') }}" class="modal-content">@csrf<div id="materialMethod"></div>
 <div class="modal-header"><h5 class="modal-title" id="materialModalTitle">Add material</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3">
  <div class="col-md-6"><label class="form-label">Internal code *</label><input id="materialCode" name="internal_code" class="form-control" required></div>
  <div class="col-md-6"><label class="form-label">Old code</label><input id="materialOldCode" name="old_code" class="form-control"></div>
  <div class="col-md-6"><label class="form-label">Category *</label><select id="materialCategory" name="category_id" class="form-select" required onchange="filterSubcategories()"><option value="">Select category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
  <div class="col-md-6"><label class="form-label">Subcategory</label><select id="materialSubcategory" name="subcategory_id" class="form-select"><option value="">No subcategory</option>@foreach($subcategories as $subcategory)<option value="{{ $subcategory->id }}" data-category="{{ $subcategory->category_id }}">{{ $subcategory->name }}</option>@endforeach</select></div>
  @include('admin.master-data.material-images')
  <div class="col-md-6"><label class="form-label">Name *</label><input id="materialName" name="material_name" class="form-control" required></div>
  <div class="col-md-4"><label class="form-label">Color</label><input id="materialColor" name="color" class="form-control"></div><div class="col-md-4"><label class="form-label">Size</label><input id="materialSize" name="size" class="form-control"></div><div class="col-md-4"><label class="form-label">Unit *</label><input id="materialUnit" name="unit" value="M" class="form-control" required></div>
 </div></div><div class="modal-footer"><button class="btn btn-primary">Save material</button></div>
</form></div></div>

<div class="modal fade" id="taxonomyModal"><div class="modal-dialog modal-xl modal-dialog-scrollable"><div class="modal-content"><div class="modal-header"><h5 class="modal-title">Manage categories</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-4">
 <div class="col-md-6"><h6>Categories</h6><form method="POST" action="{{ route('admin.master-data.material-categories.store') }}" class="input-group mb-3">@csrf<input name="name" class="form-control" placeholder="New category" required><button class="btn btn-primary">Add</button></form>
 <div id="categoryList">@forelse($categories as $category)<div class="border rounded p-2 mb-2 d-flex gap-2 taxonomy-category" data-name="{{ Str::lower($category->name) }}"><form method="POST" action="{{ route('admin.master-data.material-categories.update', $category->id) }}" class="d-flex gap-2 flex-grow-1">@csrf @method('PATCH')<input name="name" value="{{ $category->name }}" class="form-control form-control-sm" required><button class="btn btn-sm btn-outline-primary"><i class="bi bi-check-lg"></i></button></form><form method="POST" action="{{ route('admin.master-data.material-categories.destroy', $category->id) }}" onsubmit="return confirm('Delete this category?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div>@empty<p class="text-muted">No categories yet.</p>@endforelse</div></div>
 <div class="col-md-6"><h6>Subcategories</h6><form method="POST" action="{{ route('admin.master-data.material-subcategories.store') }}" class="input-group mb-3">@csrf<select name="category_id" class="form-select" required><option value="">Category</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select><input name="name" class="form-control" placeholder="New subcategory" required><button class="btn btn-primary">Add</button></form>
 <div class="mb-3"><select id="subcategoryCategoryFilter" class="form-select form-select-sm"><option value="">All categories</option>@foreach($categories as $category)<option value="{{ $category->id }}">{{ $category->name }}</option>@endforeach</select></div>
 <div id="subcategoryList">@forelse($subcategories as $subcategory)<div class="border rounded p-2 mb-2 d-flex gap-2 align-items-start taxonomy-subcategory" data-category="{{ $subcategory->category_id }}" data-name="{{ Str::lower($subcategory->name) }}"><form method="POST" action="{{ route('admin.master-data.material-subcategories.update', $subcategory->id) }}" class="d-flex gap-2 flex-grow-1 taxonomy-subcategory-update">@csrf @method('PATCH')<select name="category_id" class="form-select form-select-sm" required>@foreach($categories as $category)<option value="{{ $category->id }}" @selected($subcategory->category_id == $category->id)>{{ $category->name }}</option>@endforeach</select><input name="name" value="{{ $subcategory->name }}" class="form-control form-control-sm" required><button class="btn btn-sm btn-outline-primary flex-shrink-0"><i class="bi bi-check-lg"></i></button></form><form method="POST" action="{{ route('admin.master-data.material-subcategories.destroy', $subcategory->id) }}" class="flex-shrink-0" onsubmit="return confirm('Delete this subcategory?')">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger"><i class="bi bi-trash"></i></button></form></div>@empty<p class="text-muted">No subcategories yet.</p>@endforelse</div></div>
</div></div></div></div></div>

<div class="modal fade" id="mappingModal"><div class="modal-dialog"><form method="POST" action="{{ route('admin.master-data.material-vendors.store') }}" class="modal-content">@csrf<div class="modal-header"><h5 class="modal-title">Map material to supplier</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div><div class="modal-body"><div class="row g-3">
 <div class="col-12"><label class="form-label">Material *</label><select name="material_id" class="form-select" required><option value="">Select material</option>@foreach($materials as $material)<option value="{{ $material->id }}">{{ $material->internal_code }} — {{ $material->material_name }}</option>@endforeach</select></div><div class="col-12"><label class="form-label">Supplier *</label><select name="vendor_id" class="form-select" required><option value="">Select supplier</option>@foreach($suppliers as $supplier)<option value="{{ $supplier->id }}">{{ $supplier->code }} — {{ $supplier->name }}</option>@endforeach</select></div><div class="col-md-6"><label class="form-label">Supplier item code</label><input name="vendor_item_code" class="form-control"></div><div class="col-md-6"><label class="form-label">Product Description</label><input name="supplier_description" maxlength="500" class="form-control"></div><div class="col-md-6"><label class="form-label">Color code</label><input name="supplier_color_code" maxlength="100" class="form-control"></div><div class="col-md-6"><label class="form-label">Unit price *</label><input type="number" min="0" step="0.0001" name="unit_price" value="0.0000" class="form-control" required></div><div class="col-md-6"><label class="form-label">Lead time (days) *</label><input type="number" min="0" name="lead_time_days" value="0" class="form-control" required></div><div class="col-md-6 d-flex align-items-end"><div class="form-check mb-2"><input class="form-check-input" type="checkbox" value="1" name="is_default_vendor" id="defaultVendor"><label class="form-check-label" for="defaultVendor">Default supplier</label></div></div>
 </div></div><div class="modal-footer"><button class="btn btn-primary">Save mapping</button></div></form></div></div>
@include('admin.master-data.partials.edit-mapping')
@endif
@endsection
@push('scripts')
<script>
document.querySelectorAll('input[list]').forEach(input => {
    const source = document.getElementById(input.getAttribute('list'));
    if (!source) return;
    const suggestions = [...source.querySelectorAll('option')].map(option => option.value).filter(Boolean);
    input.removeAttribute('list');
    const menu = document.createElement('div');
    menu.className = 'search-suggest-menu';
    input.parentElement.appendChild(menu);
    let activeIndex = -1;
    const close = () => { menu.classList.remove('show'); activeIndex = -1; };
    const render = () => {
        const term = input.value.trim().toLocaleLowerCase();
        const matches = suggestions.filter(value => !term || value.toLocaleLowerCase().includes(term)).slice(0, 10);
        menu.replaceChildren();
        activeIndex = -1;
        matches.forEach(value => {
            const option = document.createElement('button');
            option.type = 'button';
            option.className = 'search-suggest-option';
            option.textContent = value;
            option.addEventListener('mousedown', event => event.preventDefault());
            option.addEventListener('click', () => { input.value = value; close(); input.focus(); });
            menu.appendChild(option);
        });
        menu.classList.toggle('show', matches.length > 0);
    };
    input.addEventListener('focus', render);
    input.addEventListener('input', render);
    input.addEventListener('keydown', event => {
        const options = [...menu.querySelectorAll('.search-suggest-option')];
        if (!options.length || !menu.classList.contains('show')) return;
        if (event.key === 'ArrowDown' || event.key === 'ArrowUp') {
            event.preventDefault();
            activeIndex = (activeIndex + (event.key === 'ArrowDown' ? 1 : options.length - 1)) % options.length;
            options.forEach((option, index) => option.classList.toggle('active', index === activeIndex));
        } else if (event.key === 'Enter' && activeIndex >= 0) {
            event.preventDefault();
            input.value = options[activeIndex].textContent;
            close();
        } else if (event.key === 'Escape') close();
    });
    input.addEventListener('blur', () => setTimeout(close, 120));
});

const materialSelections = [...document.querySelectorAll('.material-copy-selection')];
const selectPageMaterials = document.getElementById('selectPageMaterials');
function updateMaterialSelection() {
    if (!selectPageMaterials) return;
    const count = materialSelections.filter(input => input.checked).length;
    document.getElementById('selectedMaterialCount').textContent = count;
    document.getElementById('copySelectedButton').disabled = count === 0;
    selectPageMaterials.checked = count > 0 && count === materialSelections.length;
    selectPageMaterials.indeterminate = count > 0 && count < materialSelections.length;
}
selectPageMaterials?.addEventListener('change', () => { materialSelections.forEach(input => input.checked = selectPageMaterials.checked); updateMaterialSelection(); });
materialSelections.forEach(input => input.addEventListener('change', updateMaterialSelection));
updateMaterialSelection();
document.querySelectorAll('.material-usage-button').forEach(button => button.addEventListener('click', () => {
    const list = document.getElementById('materialUsageList');
    document.getElementById('materialUsageCode').textContent = `NPL: ${button.dataset.materialCode}`;
    list.replaceChildren();
    JSON.parse(button.dataset.itemCodes || '[]').forEach(itemCode => {
        const item = document.createElement('li');
        item.className = 'list-group-item';
        item.textContent = itemCode;
        list.appendChild(item);
    });
    bootstrap.Modal.getOrCreateInstance(document.getElementById('materialUsageModal')).show();
}));
function filterSubcategories(selected=''){const category=document.getElementById('materialCategory').value,select=document.getElementById('materialSubcategory');[...select.options].forEach((o,i)=>{if(i)o.hidden=o.dataset.category!==category});if(selected&&[...select.options].some(o=>o.value==selected&&!o.hidden))select.value=selected;else if(select.selectedOptions[0]?.hidden)select.value=''}
function newMaterial(){const f=document.getElementById('materialForm');f.reset();f.action=@json(route('admin.master-data.materials.store'));document.getElementById('materialMethod').innerHTML='';document.getElementById('materialModalTitle').textContent='Add material';document.getElementById('materialUnit').value='M';filterSubcategories();resetMaterialImage();bootstrap.Modal.getOrCreateInstance(document.getElementById('materialModal')).show()}
function editMaterial(m){const f=document.getElementById('materialForm');f.action=@json(url('admin/master-data/materials'))+'/'+m.id;document.getElementById('materialMethod').innerHTML='<input type="hidden" name="_method" value="PATCH">';document.getElementById('materialModalTitle').textContent='Edit material';for(const [id,key] of Object.entries({materialCode:'internal_code',materialOldCode:'old_code',materialName:'material_name',materialColor:'color',materialSize:'size',materialUnit:'unit',materialCategory:'category_id'}))document.getElementById(id).value=m[key]||'';filterSubcategories(m.subcategory_id||'');resetMaterialImage(m.image_path ? @json(url('admin/master-data/materials'))+'/'+m.id+'/image' : null);bootstrap.Modal.getOrCreateInstance(document.getElementById('materialModal')).show()}

function filterMaterialSubcategories(reset=false){const category=document.getElementById('materialCategoryFilter')?.value||'',select=document.getElementById('materialSubcategoryFilter');if(!select)return;[...select.options].forEach((option,index)=>{if(index)option.hidden=!!category&&option.dataset.category!==category});if(reset&&select.selectedOptions[0]?.hidden)select.value=''}
document.getElementById('materialCategoryFilter')?.addEventListener('change',()=>filterMaterialSubcategories(true));
filterMaterialSubcategories();
function filterMappingSubcategories(){
 if(!document.getElementById('mappingCategoryFilter'))return;
 const category=document.getElementById('mappingCategoryFilter').value;
 const select=document.getElementById('mappingSubcategoryFilter');
 [...select.options].forEach((option,index)=>{if(index){option.hidden=!!category&&option.dataset.category!==category;option.disabled=option.hidden;}});
 if(select.selectedOptions[0]?.hidden)select.value='';
}
document.getElementById('mappingCategoryFilter').addEventListener('change',filterMappingSubcategories);
filterMappingSubcategories();

function taxonomyName(item){return (item.querySelector('input[name="name"]')?.value||item.dataset.name||'').trim().toLocaleLowerCase()}
function sortTaxonomy(listId,itemSelector){const list=document.getElementById(listId);if(!list)return;[...list.querySelectorAll(itemSelector)].sort((a,b)=>taxonomyName(a).localeCompare(taxonomyName(b),undefined,{sensitivity:'base'})).forEach(item=>list.appendChild(item))}
function taxonomyCategoryName(item){const select=item.querySelector('select[name="category_id"]'),option=select?.options[select.selectedIndex];return (option?.textContent||'').trim().toLocaleLowerCase()}
function applyCategoryFilter(){document.querySelectorAll('.taxonomy-category').forEach(item=>item.hidden=false);sortTaxonomy('categoryList','.taxonomy-category')}
function applySubcategoryFilter(){const category=document.getElementById('subcategoryCategoryFilter')?.value||'',list=document.getElementById('subcategoryList');document.querySelectorAll('.taxonomy-subcategory').forEach(item=>{const currentCategory=item.querySelector('select[name="category_id"]')?.value||item.dataset.category;item.hidden=!!category&&currentCategory!==category});[...list.querySelectorAll('.taxonomy-subcategory')].sort((a,b)=>taxonomyCategoryName(a).localeCompare(taxonomyCategoryName(b),undefined,{sensitivity:'base'})||taxonomyName(a).localeCompare(taxonomyName(b),undefined,{sensitivity:'base'})).forEach(item=>list.appendChild(item))}
document.getElementById('subcategoryCategoryFilter')?.addEventListener('change',applySubcategoryFilter);
document.getElementById('subcategoryList')?.addEventListener('change',event=>{if(event.target.matches('select[name="category_id"]'))applySubcategoryFilter()});
document.getElementById('taxonomyModal')?.addEventListener('shown.bs.modal',()=>{applyCategoryFilter();applySubcategoryFilter()});
</script>
@endpush
