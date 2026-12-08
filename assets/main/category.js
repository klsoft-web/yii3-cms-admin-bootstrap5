setOrderThenAddEventListenerToChildCategories(document.getElementById('child-categories-container'));


document.getElementById('add-cat-item-search')?.addEventListener('input', (event) => {
    findChildCategories(event.target.value);
});

function findChildCategories(searchText) {
    const searchResultEl = document.getElementById('add-cat-item-search-result');
    if (searchResultEl !== null) {
        const searchTextTrimmed = searchText.trim();
        if (searchTextTrimmed.length > 0) {
            const csrf = getCsrf();
            if (csrf !== null) {
                searchResultEl.innerHTML = ' <span id="add-cat-item-spinner" class="spinner-border text-secondary" aria-hidden="true"/>';
                const request = new XMLHttpRequest();
                request.open('POST', '/admin/category-find-child-categories');
                request.onload = function () {
                    if (request.status === 200) {
                        searchResultEl.innerHTML = request.responseText;
                        addEventListenerToSearchResult();
                    } else {
                        searchResultEl.innerHTML = '';
                    }
                };
                request.onerror = function () {
                    searchResultEl.innerHTML = '';
                };

                const formData = new FormData();
                formData.append('_csrf', csrf);
                formData.append('currentCategoryId', getCurrentCategoryId());
                formData.append('search', searchTextTrimmed);
                request.send(formData);
            }
        } else {
            searchResultEl.innerHTML = '';
        }
    }
}

function getCurrentCategoryId() {
    const form = document.getElementById('edit-form');
    if (form) {
        for (const child of form.children) {
            if (child.hasAttribute('name') && child.attributes['name'].value === 'id') {
                return child.value !== '' ? child.value : null;
            }
        }
    }
    return null;
}

addEventListenerToSearchResult();

function addEventListenerToSearchResult() {
    const inputElList = document.getElementById('add-cat-item-search-result')?.getElementsByTagName('input')
    if (inputElList !== null) {
        for (const inputEl of inputElList) {
            inputEl.addEventListener('click', () => {
                let isAllUnchecked = true;
                for (const inputEl of inputElList) {
                    if (inputEl.checked) {
                        isAllUnchecked = false;
                        break;
                    }
                }
                document.getElementById('add-cat-item-btn').disabled = isAllUnchecked;
            });
        }
    }
}

document.getElementById('add-cat-item-btn')?.addEventListener('click', () => {
    const childCategories = [];
    const inputElList = document.getElementById('add-cat-item-search-result')?.getElementsByTagName('input')
    if (inputElList !== null) {
        for (const inputEl of inputElList) {
            if (inputEl.checked) {
                childCategories.push({
                    name: inputEl.nextElementSibling.innerText, value: inputEl.value
                });
            }
        }
    }

    if (childCategories.length > 0) {
        fetchChildCategories(childCategories);
    }
});

function fetchChildCategories(childCategories) {
    const csrf = getCsrf();
    if (csrf !== null) {
        showAddCatItemBtnSpinner();

        const request = new XMLHttpRequest();
        request.open('POST', '/admin/category-fetch-child-categories');
        request.onload = function () {
            if (request.status === 200) {
                const childCategoriesContainer = document.getElementById('child-categories-container');
                if (childCategoriesContainer != null) {
                    childCategoriesContainer.innerHTML += request.responseText;
                    setOrderThenAddEventListenerToChildCategories(childCategoriesContainer);
                }
            }
            hideAddCatItemBtnBtnSpinner();
        };
        request.onerror = function () {
            hideAddCatItemBtnBtnSpinner();
        };

        const formData = new FormData();
        formData.append('_csrf', csrf);
        for (let i = 0; i < childCategories.length; i++) {
            formData.append('child_categories[' + i + '][name]', childCategories[i].name);
            formData.append('child_categories[' + i + '][value]', childCategories[i].value);
        }
        request.send(formData);
    }
}

function showAddCatItemBtnSpinner() {
    document.getElementById('add-cat-item-btn').disabled = true;
    document.getElementById('add-cat-item-btn-spinner').classList.remove('d-none');
}

function hideAddCatItemBtnBtnSpinner() {
    document.getElementById('add-cat-item-btn-spinner').classList.add('d-none');
    document.getElementById('add-cat-item-btn').disabled = false;
}

function setOrderThenAddEventListenerToChildCategories(childCategoriesContainer) {
    if (childCategoriesContainer === null) {
        return;
    }

    const catItemElList = childCategoriesContainer.getElementsByClassName('cat-item');
    for (let i = 0; i < catItemElList.length; i++) {
        const catItemEl = catItemElList[i];
        const catItemOrderElName = 'child_categories[' + catItemEl.attributes['data-key'].value + '][order]';
        for (const inputEl of catItemEl.getElementsByTagName('input')) {
            if (inputEl.name === catItemOrderElName) {
                inputEl.value = i + 1;
                break;
            }
        }

        const catItemUpElList = catItemEl.getElementsByClassName('cat-item-up');
        if (catItemUpElList.length > 0) {
            if (i > 0) {
                catItemUpElList[0].addEventListener('click', () => {
                    onChildCategoryUpClicked(i, catItemElList);
                });
            }
            catItemUpElList[0].disabled = i === 0;
        }
        const catItemRemoveElList = catItemEl.getElementsByClassName('cat-item-remove');
        if (catItemRemoveElList.length > 0) {
            catItemRemoveElList[0].addEventListener('click', () => {
                onChildCategoryRemoveClicked(i, catItemElList);
            });
        }
    }
}

function onChildCategoryUpClicked(index, catItemElList) {
    if (index === 0) {
        return;
    }

    const childCategoriesContainer = document.getElementById('child-categories-container');
    if (childCategoriesContainer != null) {
        let content = '';
        for (let i = 0; i < catItemElList.length; i++) {
            if (i !== index - 1) {
                if (i === index) {
                    content += catItemElList[i].outerHTML;
                    content += catItemElList[index - 1].outerHTML;
                } else {
                    content += catItemElList[i].outerHTML;
                }
            }
        }
        childCategoriesContainer.innerHTML = content;
        setOrderThenAddEventListenerToChildCategories(childCategoriesContainer);
    }
}

function onChildCategoryRemoveClicked(index, catItemElList) {
    const childCategoriesContainer = document.getElementById('child-categories-container');
    if (childCategoriesContainer != null) {
        let content = '';
        for (let i = 0; i < catItemElList.length; i++) {
            if (i !== index) {
                content += catItemElList[i].outerHTML;
            }
        }
        childCategoriesContainer.innerHTML = content;
        setOrderThenAddEventListenerToChildCategories(childCategoriesContainer);
    }
}
