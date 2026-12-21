#include "hardware/gpio.h"

#include "button.h"
#include "button_isr.h"
namespace hw = hardware;
#include "hardware_constants.h"
namespace hwc = hardware_constants;

namespace{
    volatile bool initialized{false};
}

hw::Button::Button(){
    if (!initialized){
        gpio_init(hwc::BUTTON_PIN);
        gpio_set_dir(hwc::BUTTON_PIN, GPIO_IN);
        gpio_pull_down(hwc::BUTTON_PIN);
        gpio_set_irq_enabled_with_callback(hwc::BUTTON_PIN, GPIO_IRQ_EDGE_RISE, true, button_isr);
        initialized = true;
    }
}