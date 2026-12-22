#include "hardware/gpio.h"

#include "led.h"
namespace hw = hardware;
#include "hardware_constants.h"
namespace hwc = hardware_constants;

namespace{
    volatile bool initialized{false};
}

hw::led::led(){
    // initialize the led light with gpio_init() 
    // and make sure it can't be initialized twice
}

void hw::led::toggle(){
    // toggle led light with gpio_put()
}
