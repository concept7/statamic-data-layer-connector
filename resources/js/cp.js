import DataLayerConnector from './components/DataLayerConnector.vue';

Statamic.booting(() => {
    Statamic.$components.register('data-layer-connector', DataLayerConnector);
});
