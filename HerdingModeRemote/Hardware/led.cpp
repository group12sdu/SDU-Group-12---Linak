#include "hardware/gpio.h"

#include "led.h"
namespace hw = hardware;
#include "hardware_constants.h"
namespace hwc = hardware_constants;

namespace{
    volatile bool initialized{false};
    volatile bool state{false};
}

hw::led::led(){
    if (!initialized){
        gpio_init(hwc::LED_PIN);
        gpio_set_dir(hwc::LED_PIN, GPIO_OUT);
        gpio_put(hwc::LED_PIN, false);
        state = false;
        initialized = true;
    }
}

void hw::led::toggle(){
    if (!initialized){
        return;
    }

    state = !state;
    gpio_put(hwc::LED_PIN, state);
}
