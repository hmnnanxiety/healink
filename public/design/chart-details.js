const chartDetails = document.createElement('div');
chartDetails.className = 'chart-tooltip';
chartDetails.hidden = true;
chartDetails.setAttribute('aria-hidden', 'true');
document.body.append(chartDetails);

let activePoint;
function showChartDetail(point) {
    activePoint?.classList.remove('is-chart-active');
    activePoint = point;
    point.classList.add('is-chart-active');
    chartDetails.textContent = point.dataset.chartDetail;
    chartDetails.hidden = false;
    const rect = point.getBoundingClientRect();
    const width = chartDetails.offsetWidth;
    const height = chartDetails.offsetHeight;
    chartDetails.style.left = Math.max(8, Math.min(rect.left + (rect.width - width) / 2, innerWidth - width - 8)) + 'px';
    chartDetails.style.top = (rect.top > height + 12
        ? rect.top - height - 6
        : Math.min(rect.bottom + 6, innerHeight - height - 8)) + 'px';
}

function hideChartDetail() {
    activePoint?.classList.remove('is-chart-active');
    activePoint = null;
    chartDetails.hidden = true;
}

for (const eventName of ['pointerover', 'focusin', 'click']) {
    document.addEventListener(eventName, event => {
        const point = event.target.closest('[data-chart-detail]');
        if (point) showChartDetail(point);
        else if (eventName === 'click') hideChartDetail();
    });
}

for (const eventName of ['pointerout', 'focusout']) {
    document.addEventListener(eventName, event => {
        if (activePoint?.contains(event.target) && !activePoint.contains(event.relatedTarget)) hideChartDetail();
    });
}
document.addEventListener('keydown', event => {
    if (event.key === 'Escape') hideChartDetail();
});
window.addEventListener('scroll', hideChartDetail, true);
window.addEventListener('resize', hideChartDetail);
