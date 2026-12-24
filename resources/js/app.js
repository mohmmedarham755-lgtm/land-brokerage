import 'bootstrap/dist/js/bootstrap.bundle.min.js';

const provinceSelect = document.querySelector('#province');
const districtSelect = document.querySelector('#district');
const citySelect = document.querySelector('#city');

if (provinceSelect && districtSelect && citySelect) {
    const selectedProvince = provinceSelect.value;
    const selectedDistrict = districtSelect.value;
    const selectedCity = citySelect.value;

    const filterLocationOptions = () => {
        const provinceId = provinceSelect.value;

        [...districtSelect.options].forEach((option) => {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            option.hidden = Boolean(provinceId) && option.dataset.province !== provinceId;
        });

        if (
            districtSelect.value
            && [...districtSelect.selectedOptions].some((option) => option.hidden)
        ) {
            districtSelect.value = '';
        }

        const districtId = districtSelect.value;

        [...citySelect.options].forEach((option) => {
            if (!option.value) {
                option.hidden = false;
                return;
            }

            let visible = true;

            if (districtId) {
                visible = option.dataset.district === districtId;
            } else if (provinceId) {
                visible = option.dataset.province === provinceId;
            }

            option.hidden = !visible;
        });

        if (
            citySelect.value
            && [...citySelect.selectedOptions].some((option) => option.hidden)
        ) {
            citySelect.value = '';
        }
    };

    provinceSelect.addEventListener('change', filterLocationOptions);
    districtSelect.addEventListener('change', () => {
        citySelect.value = '';
        filterLocationOptions();
    });

    provinceSelect.value = selectedProvince;
    districtSelect.value = selectedDistrict;
    citySelect.value = selectedCity;
    filterLocationOptions();
}
